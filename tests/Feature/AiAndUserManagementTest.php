<?php

namespace Tests\Feature;

use App\Enums\BoardPermission;
use App\Enums\CardPriority;
use App\Livewire\AiSettingsPage;
use App\Livewire\BoardShow;
use App\Livewire\CommandPalette;
use App\Livewire\InboxDrawer;
use App\Livewire\Modals\AddFriendsToBoard;
use App\Livewire\Modals\BoardSettings;
use App\Livewire\Modals\EditCard;
use App\Livewire\UserManagement;
use App\Livewire\VoiceArchitectDrawer;
use App\Models\AiRun;
use App\Models\AiSetting;
use App\Models\Board;
use App\Models\Card;
use App\Models\CardComment;
use App\Models\Column;
use App\Models\InboxItem;
use App\Models\Label;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BoardSharedNotification;
use App\Notifications\CardAssignedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AiAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $roleSlug, array $attributes = []): User
    {
        $role = Role::findBySlug($roleSlug);
        $this->assertNotNull($role, "Seeded role {$roleSlug} must exist.");

        return User::factory()->create(array_merge([
            'role_id' => $role->id,
            'is_active' => true,
        ], $attributes));
    }

    private function configureGapGpt(string $apiKey = 'gapgpt-test-secret-key-1234', bool $enabled = true): AiSetting
    {
        $setting = AiSetting::query()->first() ?? new AiSetting();
        $setting->provider = 'gapgpt';
        $setting->base_url = 'https://api.gapgpt.app/v1';
        $setting->chat_model = 'gpt-4o-mini';
        $setting->audio_model = 'whisper-1';
        $setting->temperature = 0.2;
        $setting->is_enabled = $enabled;
        $setting->setPlainApiKey($apiKey);
        $setting->save();

        return $setting;
    }

    public function test_rbac_user_and_custom_role_management_with_privilege_escalation_guards(): void
    {
        Notification::fake();

        $admin = $this->userWithRole('super_admin', ['name' => 'Root Admin']);
        $manager = $this->userWithRole('manager', ['name' => 'Team Manager']);
        $member = $this->userWithRole('member', ['name' => 'Regular Member']);

        $board = Board::factory()->create(['owner_id' => $admin->id, 'title' => 'Platform Launch']);

        // Role without users.view is forbidden from /users; Member can view directory but cannot create users/roles
        $noViewRole = Role::create(['slug' => 'guest-viewer', 'name' => 'No Directory', 'is_system' => false]);
        $noViewUser = User::factory()->create(['role_id' => $noViewRole->id, 'is_active' => true]);
        $this->actingAs($noViewUser)->get(route('users.index'))->assertForbidden();

        $this->actingAs($member)
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('Create New User');

        Livewire::actingAs($member)
            ->test(UserManagement::class)
            ->set('newName', 'Blocked')
            ->set('newEmail', 'blocked@example.com')
            ->set('newPassword', 'secret123')
            ->call('createUser')
            ->assertForbidden();

        // Admin creates a new teammate with aliases, job title, and initial board share
        $memberRole = Role::findBySlug('member');
        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->set('newName', 'Sara Karimi')
            ->set('newEmail', 'sara@example.com')
            ->set('newPassword', 'secret123')
            ->set('newJobTitle', 'UI Designer')
            ->set('newAliasesInput', 'Sara, سارا')
            ->set('newRoleId', (string) $memberRole->id)
            ->set('newBoardId', (string) $board->id)
            ->set('newBoardPermission', BoardPermission::EDIT->value)
            ->call('createUser')
            ->assertHasNoErrors();

        $sara = User::where('email', 'sara@example.com')->firstOrFail();
        $this->assertNotNull($sara->email_verified_at);
        $this->assertSame('UI Designer', $sara->job_title);
        $this->assertContains('Sara', $sara->aliases);
        $this->assertTrue($board->users()->where('users.id', $sara->id)->exists());
        Notification::assertSentTo($sara, BoardSharedNotification::class);

        // Privilege escalation guard: Manager cannot create or promote a super_admin user
        $superAdminRole = Role::findBySlug('super_admin');
        Livewire::actingAs($manager)
            ->test(UserManagement::class)
            ->set('newName', 'Rogue Admin')
            ->set('newEmail', 'rogue@example.com')
            ->set('newPassword', 'secret123')
            ->set('newRoleId', (string) $superAdminRole->id)
            ->call('createUser')
            ->assertForbidden();

        // Manager cannot edit super_admin account or assign super_admin role
        Livewire::actingAs($manager)
            ->test(UserManagement::class)
            ->call('startEditUser', $admin->id)
            ->assertForbidden();

        // Admin creates a custom role and updates its permissions
        $aiUsePerm = Permission::where('slug', 'ai.use')->firstOrFail();
        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->set('activeTab', 'roles')
            ->set('newRoleName', 'QA Lead')
            ->set('newRoleDescription', 'Quality lead role')
            ->set('newRolePermissionIds', [$aiUsePerm->id])
            ->call('createRole')
            ->assertHasNoErrors();

        $qaRole = Role::where('name', 'QA Lead')->firstOrFail();
        $this->assertTrue($qaRole->permissions()->where('slug', 'ai.use')->exists());

        // Deactivated user cannot log in
        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->call('toggleUserActive', $sara->id);

        $sara->refresh();
        $this->assertFalse($sara->is_active);

        auth()->logout();
        Volt::test('pages.auth.login')
            ->set('form.email', 'sara@example.com')
            ->set('form.password', 'secret123')
            ->call('login')
            ->assertHasErrors('form.email');
        $this->assertGuest();
    }

    public function test_team_board_sharing_modal_lists_active_team_users_without_friendship(): void
    {
        $owner = $this->userWithRole('manager', ['name' => 'Board Owner']);
        $teammate = $this->userWithRole('member', ['name' => 'Dev Teammate', 'job_title' => 'Backend Engineer']);
        $inactive = $this->userWithRole('member', ['name' => 'Inactive User', 'is_active' => false]);
        $board = Board::factory()->create(['owner_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(AddFriendsToBoard::class, ['board' => $board])
            ->assertSee('Dev Teammate')
            ->assertDontSee('Inactive User')
            ->set('friend_id', $teammate->id)
            ->set('permission', BoardPermission::EDIT->value)
            ->call('shareWithFriend')
            ->assertHasNoErrors();

        $this->assertTrue($board->users()->where('users.id', $teammate->id)->exists());
    }

    public function test_gapgpt_ai_settings_encryption_and_connection_test(): void
    {
        $admin = $this->userWithRole('super_admin');
        $member = $this->userWithRole('member');

        $this->actingAs($member)->get(route('ai.settings'))->assertForbidden();
        $this->actingAs($admin)->get(route('ai.settings'))->assertOk()->assertSee('GapGPT');

        Http::fake([
            'https://api.gapgpt.ir/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => '{"ok":true}']]],
                'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 5],
            ], 200),
        ]);

        $component = Livewire::actingAs($admin)
            ->test(AiSettingsPage::class)
            ->call('applyPreset', 'gapgpt_ir')
            ->set('api_key', 'sk-gapgpt-ultra-secret-9988')
            ->call('save')
            ->assertHasNoErrors()
            ->call('runConnectionTest');

        $component->assertSet('testResult.ok', true);

        // Verify raw key is encrypted in DB and never leaked to component state
        $setting = AiSetting::query()->firstOrFail();
        $this->assertSame('gapgpt_ir', $setting->provider);
        $this->assertSame('https://api.gapgpt.ir/v1', $setting->base_url);
        $this->assertNotSame('sk-gapgpt-ultra-secret-9988', $setting->getRawOriginal('api_key_encrypted'));
        $this->assertSame('sk-gapgpt-ultra-secret-9988', Crypt::decryptString($setting->getRawOriginal('api_key_encrypted')));
        $this->assertSame('', $component->get('api_key'));
    }

    public function test_voice_architect_end_to_end_creates_board_lists_new_user_and_assigned_cards(): void
    {
        Notification::fake();
        $this->configureGapGpt();

        $manager = $this->userWithRole('manager', ['name' => 'Behzad Director']);
        $ali = $this->userWithRole('member', [
            'name' => 'Ali Rezaei',
            'job_title' => 'Backend Developer',
            'aliases' => ['علی', 'Ali'],
        ]);

        Http::fake([
            'https://api.gapgpt.app/v1/audio/transcriptions' => Http::response([
                'text' => 'یه پروژه جدید بساز به نام کمپین نوروزی با ستون‌های ایده، در حال انجام و انجام‌شده. تسک طراحی بنر با اولویت بالا بساز و بده به نگار که تازه استخدام شده، و تسک تنظیم API رو بده به علی.',
            ], 200),
            'https://api.gapgpt.app/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'summary' => 'پروژه کمپین نوروزی با ۳ ستون، ۲ کارت و ۱ کاربر جدید آماده شد.',
                            'board' => [
                                'action' => 'create',
                                'existing_board_id' => null,
                                'title' => 'کمپین نوروزی',
                                'description' => 'مدیریت تسک‌های کمپین',
                                'theme' => 'indigo',
                                'workspace_id' => null,
                            ],
                            'columns' => ['ایده', 'در حال انجام', 'انجام‌شده'],
                            'new_users' => [[
                                'name' => 'Negar Ahmadi',
                                'email' => 'negar@team.local',
                                'job_title' => 'Graphic Designer',
                                'aliases' => ['نگار', 'Negar'],
                                'role_slug' => 'member',
                                'board_permission' => 'Edit',
                            ]],
                            'cards' => [
                                [
                                    'title' => 'طراحی بنر',
                                    'column' => 'ایده',
                                    'notes' => 'ابعاد اینستاگرام و وب',
                                    'priority' => 'high',
                                    'due_date' => '2026-12-20',
                                    'labels' => [['name' => 'Design', 'color' => 'pink']],
                                    'checklists' => [['title' => 'گام‌ها', 'items' => ['طراحی اولیه', 'تایید نهایی']]],
                                    'assignee_ids' => [],
                                    'spoken_assignees' => ['نگار'],
                                ],
                                [
                                    'title' => 'تنظیم API',
                                    'column' => 'در حال انجام',
                                    'notes' => 'اتصال درگاه',
                                    'priority' => 'urgent',
                                    'due_date' => null,
                                    'labels' => [],
                                    'checklists' => [],
                                    'assignee_ids' => [],
                                    'spoken_assignees' => ['علی'],
                                ],
                            ],
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                ]],
                'usage' => ['prompt_tokens' => 250, 'completion_tokens' => 180],
            ], 200),
        ]);

        $audio = UploadedFile::fake()->create('command.webm', 64, 'audio/webm');

        $drawer = Livewire::actingAs($manager)
            ->test(VoiceArchitectDrawer::class)
            ->call('openDrawer')
            ->set('language', 'fa')
            ->set('audioFile', $audio)
            ->call('analyzeAudio')
            ->assertHasNoErrors();

        $blueprint = $drawer->get('blueprint');
        $this->assertNotNull($blueprint);
        $this->assertSame('کمپین نوروزی', $blueprint['board']['title']);
        // Deterministic PHP alias matcher must have resolved "علی" to $ali->id even when LLM left assignee_ids empty
        $this->assertContains($ali->id, $blueprint['cards'][1]['assignee_ids']);

        $drawer->call('applyBlueprint')->assertHasNoErrors();

        $summary = $drawer->get('resultSummary');
        $this->assertNotNull($summary);
        $this->assertSame(3, $summary['columns_created']);
        $this->assertSame(2, $summary['cards_created']);
        $this->assertCount(1, $summary['created_users']);

        $board = Board::findOrFail($summary['board_id']);
        $this->assertSame('کمپین نوروزی', $board->title);

        $negar = User::where('email', 'negar@team.local')->firstOrFail();
        $this->assertNotNull($negar->email_verified_at);
        $this->assertTrue($board->users()->where('users.id', $negar->id)->exists());
        Notification::assertSentTo($negar, BoardSharedNotification::class);

        $bannerCard = Card::where('title', 'طراحی بنر')->firstOrFail();
        $this->assertTrue($bannerCard->assignees()->where('users.id', $negar->id)->exists());
        $this->assertTrue($bannerCard->labels()->where('name', 'Design')->exists());
        $this->assertSame(2, $bannerCard->subtasks()->count());

        $apiCard = Card::where('title', 'تنظیم API')->firstOrFail();
        $this->assertTrue($apiCard->assignees()->where('users.id', $ali->id)->exists());
        $this->assertTrue($board->users()->where('users.id', $ali->id)->exists());
        Notification::assertSentTo($ali, CardAssignedNotification::class);

        $this->assertDatabaseHas('ai_runs', ['feature' => 'voice_transcribe', 'status' => 'success']);
        $this->assertDatabaseHas('ai_runs', ['feature' => 'voice_architect', 'status' => 'success']);
    }

    public function test_voice_architect_permissions_and_existing_board_targeting(): void
    {
        $this->configureGapGpt();

        $viewer = $this->userWithRole('viewer');
        Livewire::actingAs($viewer)
            ->test(VoiceArchitectDrawer::class)
            ->call('openDrawer')
            ->assertForbidden();

        // A custom role has ai.voice_architect + boards.create but NOT users.create
        $voicePerm = Permission::where('slug', 'ai.voice_architect')->firstOrFail();
        $aiPerm = Permission::where('slug', 'ai.use')->firstOrFail();
        $restrictedRole = Role::create(['slug' => 'planner', 'name' => 'Planner', 'is_system' => false]);
        $restrictedRole->permissions()->sync([$voicePerm->id, $aiPerm->id]);

        $planner = User::factory()->create(['role_id' => $restrictedRole->id, 'is_active' => true]);
        $board = Board::factory()->create(['owner_id' => $planner->id, 'title' => 'Mobile v2']);
        $col = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $planner->id, 'title' => 'Backlog']);

        Http::fake([
            'https://api.gapgpt.app/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'summary' => 'Added card to Mobile v2',
                            'board' => [
                                'action' => 'existing',
                                'existing_board_id' => $board->id,
                                'title' => 'Mobile v2',
                            ],
                            'columns' => ['Backlog', 'QA'],
                            'new_users' => [[
                                'approved' => true,
                                'name' => 'Unauthorized New User',
                                'email' => 'unauth@team.local',
                                'role_slug' => 'member',
                                'board_permission' => 'Edit',
                            ]],
                            'cards' => [[
                                'title' => 'Write E2E tests',
                                'column' => 'QA',
                                'priority' => 'medium',
                                'assignee_ids' => [],
                                'spoken_assignees' => [],
                            ]],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        Livewire::actingAs($planner)
            ->test(VoiceArchitectDrawer::class)
            ->call('openDrawer', $board->id)
            ->set('transcript', 'Add Write E2E tests to QA on Mobile v2')
            ->call('analyzeTranscript')
            ->call('applyBlueprint')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('columns', ['board_id' => $board->id, 'title' => 'QA']);
        $this->assertDatabaseHas('cards', ['title' => 'Write E2E tests']);
        $this->assertDatabaseMissing('users', ['email' => 'unauth@team.local']);
    }

    public function test_contextual_ai_integrations_across_card_inbox_analytics_automation_and_command_palette(): void
    {
        $this->configureGapGpt();

        $owner = $this->userWithRole('manager', ['name' => 'Project Lead']);
        $dev = $this->userWithRole('member', ['name' => 'Mina Dev', 'job_title' => 'Backend']);
        $outsider = $this->userWithRole('manager', ['name' => 'Other Manager']);

        $board = Board::factory()->create(['owner_id' => $owner->id, 'title' => 'Core API']);
        $board->users()->attach($dev->id, ['permission' => BoardPermission::EDIT->value]);
        $todo = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'To Do']);
        $done = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'Done']);
        $label = Label::create(['board_id' => $board->id, 'name' => 'API', 'color' => 'indigo']);

        $card = Card::factory()->create([
            'column_id' => $todo->id,
            'owner_id' => $owner->id,
            'title' => 'Build OAuth Refresh',
            'notes' => 'Draft notes',
        ]);
        CardComment::create(['card_id' => $card->id, 'user_id' => $owner->id, 'body' => 'Let us rotate tokens daily.']);
        CardComment::create(['card_id' => $card->id, 'user_id' => $dev->id, 'body' => 'Agreed, I will add tests tomorrow.']);

        // Secret board belonging to another user (must NEVER leak via CommandPalette Ask AI)
        $secretBoard = Board::factory()->create(['owner_id' => $outsider->id, 'title' => 'Secret M&A']);
        $secretCol = Column::factory()->create(['board_id' => $secretBoard->id, 'owner_id' => $outsider->id, 'title' => 'Private']);
        $secretCard = Card::factory()->create(['column_id' => $secretCol->id, 'owner_id' => $outsider->id, 'title' => 'Confidential Deal']);

        $inboxItem = InboxItem::create(['user_id' => $owner->id, 'title' => 'Verify rate limits on OAuth']);

        // All AI JSON completions in one handler keyed by payload markers (Laravel Http::fake appends stub callbacks)
        Http::fake([
            'https://api.gapgpt.app/v1/chat/completions' => function (\Illuminate\Http\Client\Request $request) use ($dev, $label, $inboxItem, $todo, $done, $card, $secretCard) {
                $userMsg = (string) ($request['messages'][1]['content'] ?? '');
                $systemMsg = (string) ($request['messages'][0]['content'] ?? '');

                if (str_contains($systemMsg, 'helping expand a Kanban card')) {
                    return Http::response(['choices' => [['message' => ['content' => json_encode([
                        'notes' => 'Implement RFC 6749 refresh rotation with reuse detection.',
                        'checklists' => [['title' => 'Implementation', 'items' => ['Add token table', 'Write unit tests']]],
                    ])]]]], 200);
                }

                if (str_contains($systemMsg, 'Suggest priority, due_date')) {
                    return Http::response(['choices' => [['message' => ['content' => json_encode([
                        'priority' => CardPriority::URGENT->value,
                        'due_date' => '2026-12-25',
                        'assignee_ids' => [$dev->id, 99999],
                        'label_ids' => [$label->id],
                        'reason' => 'Assigned to Mina based on Backend role.',
                    ])]]]], 200);
                }

                if (str_contains($systemMsg, 'Summarize the discussion thread')) {
                    return Http::response(['choices' => [['message' => ['content' => json_encode([
                        'summary' => 'Team agreed on daily token rotation.',
                        'decisions' => ['Rotate tokens daily'],
                        'action_items' => ['Mina will add tests tomorrow'],
                    ])]]]], 200);
                }

                if (str_contains($systemMsg, 'Match each personal inbox task')) {
                    return Http::response(['choices' => [['message' => ['content' => json_encode([
                        'suggestions' => [[
                            'item_id' => $inboxItem->id,
                            'column_id' => $todo->id,
                            'priority' => 'high',
                            'reason' => 'Belongs in Core API To Do',
                        ]],
                    ])]]]], 200);
                }

                if (str_contains($systemMsg, 'Analyze this Kanban board')) {
                    return Http::response(['choices' => [['message' => ['content' => json_encode([
                        'headline' => 'Sprint is active with urgent OAuth security work.',
                        'health_status' => 'attention',
                        'risks' => ['Two open cards require backend review'],
                        'bottlenecks' => ['To Do queue growing'],
                        'recommendations' => ['Prioritize OAuth Refresh first'],
                    ])]]]], 200);
                }

                if (str_contains($systemMsg, 'natural-language Kanban automation')) {
                    return Http::response(['choices' => [['message' => ['content' => json_encode([
                        'name' => 'Auto-complete in Done',
                        'is_card_button' => false,
                        'trigger_type' => 'card_moved_to_column',
                        'trigger_column_id' => $done->id,
                        'trigger_label_id' => null,
                        'action_type' => 'mark_done',
                        'action_column_id' => null,
                        'action_priority' => 'high',
                        'action_label_id' => null,
                        'action_user_id' => null,
                        'action_comment' => '',
                    ])]]]], 200);
                }

                // Workspace Q&A: intentionally try to sneak in unauthorized $secretCard->id to prove PHP filters it out
                return Http::response(['choices' => [['message' => ['content' => json_encode([
                    'answer' => 'OAuth Refresh is urgent in To Do assigned to Mina.',
                    'matched_card_ids' => [$card->id, $secretCard->id],
                ])]]]], 200);
            },
        ]);

        // 1. EditCard Copilots
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('aiExpandCard')
            ->call('aiSuggestMetadata')
            ->call('aiSummarizeComments')
            ->assertSet('aiCommentSummary.summary', 'Team agreed on daily token rotation.');

        $card->refresh();
        $this->assertStringContainsString('RFC 6749', (string) $card->notes);
        $this->assertSame(2, $card->subtasks()->count());
        $this->assertSame(CardPriority::URGENT->value, $card->priority);
        $this->assertTrue($card->assignees()->where('users.id', $dev->id)->exists());
        $this->assertTrue($card->labels()->where('labels.id', $label->id)->exists());

        // 2. Inbox AI Triage & Apply
        Livewire::actingAs($owner)
            ->test(InboxDrawer::class)
            ->call('aiTriageInbox')
            ->call('applyAllAiSuggestions');

        $this->assertDatabaseMissing('inbox_items', ['id' => $inboxItem->id]);
        $this->assertDatabaseHas('cards', ['column_id' => $todo->id, 'title' => 'Verify rate limits on OAuth', 'priority' => 'high']);

        // 3. BoardShow Analytics AI Health Brief & BoardSettings Natural-Language Automation Builder
        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->set('viewMode', 'analytics')
            ->call('generateBoardAiReport')
            ->assertSet('aiBoardReport.health_status', 'attention')
            ->assertSee('Sprint is active with urgent OAuth security work.');

        Livewire::actingAs($owner)
            ->test(BoardSettings::class, ['board' => $board])
            ->set('activeTab', 'automation')
            ->set('aiRulePrompt', 'When a card moves to Done mark it done')
            ->call('generateAutomationFromText')
            ->assertSet('newRuleName', 'Auto-complete in Done')
            ->assertSet('newRuleTriggerColumnId', (string) $done->id)
            ->call('createAutomation');

        $this->assertDatabaseHas('board_automations', [
            'board_id' => $board->id,
            'name' => 'Auto-complete in Done',
            'action_type' => 'mark_done',
        ]);

        // 4. CommandPalette Ask AI must filter out $secretCard->id from another user's private board!
        $palette = Livewire::actingAs($owner)
            ->test(CommandPalette::class)
            ->set('open', true)
            ->set('query', 'What is urgent?')
            ->call('askAi');

        $matchedIds = $palette->get('aiMatchedCardIds');
        $this->assertContains($card->id, $matchedIds);
        $this->assertNotContains($secretCard->id, $matchedIds);
    }

    public function test_persian_rtl_rendering_on_users_and_ai_settings_pages(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->post(route('locale.switch', 'fa'))
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('کاربران و نقش‌ها');

        $this->actingAs($admin)
            ->get(route('ai.settings'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('تنظیمات هوش مصنوعی و گزارش درخواست‌ها');
    }
}
