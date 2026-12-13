<?php

namespace App\Livewire;

use App\Enums\BoardPermission;
use App\Enums\BoardTheme;
use App\Enums\CardPriority;
use App\Models\AiSetting;
use App\Models\Role;
use App\Models\User;
use App\Services\AI\AiClient;
use App\Services\AI\VoiceKanbanService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class VoiceArchitectDrawer extends Component
{
    use WithFileUploads;

    public bool $open = false;

    public ?int $currentBoardId = null;

    public string $transcript = '';

    public string $language = '';

    public bool $autoApply = false;

    public $audioFile = null;

    public string $newColumnTitle = '';

    public ?array $blueprint = null;

    public ?array $resultSummary = null;

    public ?string $errorMessage = null;

    #[On('open-voice-architect')]
    public function openDrawer(?int $boardId = null): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('ai.voice_architect'), 403);

        $this->currentBoardId = $boardId;
        $this->errorMessage = null;
        $this->open = true;
    }

    public function closeDrawer(): void
    {
        $this->open = false;
    }

    public function resetSession(): void
    {
        $this->reset(['transcript', 'audioFile', 'newColumnTitle', 'blueprint', 'resultSummary', 'errorMessage']);
    }

    public function analyzeAudio(): void
    {
        $actor = auth()->user();
        abort_unless($actor && $actor->hasPermission('ai.voice_architect'), 403);

        $this->errorMessage = null;
        $this->validate([
            'audioFile' => ['required', 'file', 'max:25600'],
        ]);

        $origName = (string) ($this->audioFile->getClientOriginalName() ?: 'voice-command.webm');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION) ?: 'webm');
        $allowedExt = ['webm', 'ogg', 'oga', 'mp3', 'mpeg', 'wav', 'm4a', 'mp4', 'aac', 'flac', 'bin'];

        if (! in_array($ext, $allowedExt, true)) {
            $this->errorMessage = __('Unsupported audio format. Use WebM, OGG, MP3, WAV, or M4A.');

            return;
        }

        $realPath = $this->audioFile->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            $this->errorMessage = __('Could not read the uploaded audio file.');

            return;
        }

        try {
            $text = app(AiClient::class)->transcribeAudio(
                $realPath,
                $origName,
                $this->language !== '' ? $this->language : null,
                $actor,
            );

            $this->audioFile = null;
            $this->transcript = trim($text);

            if ($this->transcript === '') {
                $this->errorMessage = __('No speech was detected in the recording.');

                return;
            }

            $this->analyzeTranscript();
        } catch (\RuntimeException $e) {
            $this->audioFile = null;
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            $this->audioFile = null;
            Log::error('Voice Architect audio transcription failed', ['error' => $e->getMessage()]);
            $this->errorMessage = __('Failed to process audio recording. Please try typing or uploading again.');
        }
    }

    public function analyzeTranscript(): void
    {
        $actor = auth()->user();
        abort_unless($actor && $actor->hasPermission('ai.voice_architect'), 403);

        $this->errorMessage = null;
        $this->resultSummary = null;

        $this->validate([
            'transcript' => ['required', 'string', 'min:3', 'max:10000'],
        ]);

        try {
            $plan = app(VoiceKanbanService::class)->planFromTranscript(
                trim($this->transcript),
                $actor,
                $this->currentBoardId,
            );

            $this->blueprint = $plan;

            if ($this->autoApply) {
                $this->applyBlueprint();
            }
        } catch (\RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            Log::error('Voice Architect planning failed', ['error' => $e->getMessage()]);
            $this->errorMessage = __('Could not build a Kanban blueprint from that command.');
        }
    }

    public function addColumn(): void
    {
        if (! is_array($this->blueprint)) {
            return;
        }

        $title = trim($this->newColumnTitle);
        if ($title === '') {
            return;
        }

        $columns = array_values((array) ($this->blueprint['columns'] ?? []));
        if (! in_array($title, $columns, true)) {
            $columns[] = mb_substr($title, 0, 255);
            $this->blueprint['columns'] = $columns;
        }

        $this->newColumnTitle = '';
    }

    public function removeColumn(int $index): void
    {
        if (! is_array($this->blueprint)) {
            return;
        }

        $columns = array_values((array) ($this->blueprint['columns'] ?? []));
        unset($columns[$index]);
        $this->blueprint['columns'] = array_values($columns);
    }

    public function addNewUserRow(): void
    {
        if (! is_array($this->blueprint) || ! auth()->user()?->hasPermission('users.create')) {
            return;
        }

        $users = (array) ($this->blueprint['new_users'] ?? []);
        $users[] = [
            'approved' => true,
            'name' => '',
            'email' => '',
            'job_title' => '',
            'aliases' => [],
            'role_slug' => 'member',
            'board_permission' => BoardPermission::EDIT->value,
        ];
        $this->blueprint['new_users'] = array_values($users);
    }

    public function removeNewUserRow(int $index): void
    {
        if (! is_array($this->blueprint)) {
            return;
        }

        $users = (array) ($this->blueprint['new_users'] ?? []);
        unset($users[$index]);
        $this->blueprint['new_users'] = array_values($users);
    }

    public function addCardRow(): void
    {
        if (! is_array($this->blueprint)) {
            return;
        }

        $defaultCol = $this->blueprint['columns'][0] ?? __('To Do');
        $cards = (array) ($this->blueprint['cards'] ?? []);
        $cards[] = [
            'title' => '',
            'column' => $defaultCol,
            'notes' => '',
            'priority' => '',
            'start_date' => '',
            'due_date' => '',
            'labels' => [],
            'checklists' => [],
            'assignee_ids' => [],
            'spoken_assignees' => [],
        ];
        $this->blueprint['cards'] = array_values($cards);
    }

    public function removeCardRow(int $index): void
    {
        if (! is_array($this->blueprint)) {
            return;
        }

        $cards = (array) ($this->blueprint['cards'] ?? []);
        unset($cards[$index]);
        $this->blueprint['cards'] = array_values($cards);
    }

    public function toggleCardAssignee(int $cardIndex, int $userId): void
    {
        if (! is_array($this->blueprint) || ! isset($this->blueprint['cards'][$cardIndex])) {
            return;
        }

        $ids = array_map('intval', (array) ($this->blueprint['cards'][$cardIndex]['assignee_ids'] ?? []));
        if (in_array($userId, $ids, true)) {
            $ids = array_values(array_filter($ids, fn ($id) => $id !== $userId));
        } else {
            $ids[] = $userId;
        }

        $this->blueprint['cards'][$cardIndex]['assignee_ids'] = array_values(array_unique($ids));
    }

    public function applyBlueprint(): void
    {
        $actor = auth()->user();
        abort_unless($actor && $actor->hasPermission('ai.voice_architect'), 403);

        if (! is_array($this->blueprint)) {
            return;
        }

        $this->errorMessage = null;

        try {
            $result = app(VoiceKanbanService::class)->executeBlueprint($this->blueprint, $actor);

            $this->resultSummary = [
                'board_id' => $result['board']->id,
                'board_title' => $result['board']->title,
                'columns_created' => $result['columns_created'],
                'cards_created' => $result['cards_created'],
                'created_users' => array_map(fn ($cu) => [
                    'name' => $cu['user']->name,
                    'email' => $cu['user']->email,
                    'role' => $cu['role'],
                    'board_permission' => $cu['board_permission'],
                    'password' => $cu['password'],
                ], $result['created_users']),
            ];

            $this->blueprint = null;
            $this->dispatch('board-updated');
            $this->dispatch('toast', message: __('Blueprint applied to ":board" (:count cards).', [
                'board' => $result['board']->title,
                'count' => $result['cards_created'],
            ]));
        } catch (\Throwable $e) {
            Log::error('Voice Architect execution failed', ['error' => $e->getMessage()]);
            $this->errorMessage = __('Could not apply blueprint. Please check board permissions and fields.');
        }
    }

    public function render()
    {
        $user = auth()->user();
        $canUseVoice = $user && $user->hasPermission('ai.voice_architect');

        $editableBoards = collect();
        $workspaces = collect();
        $teamUsers = collect();
        $roles = collect();
        $aiSettings = null;

        if ($canUseVoice) {
            $editableBoards = $user->accessibleBoards()
                ->filter(fn ($board) => Gate::forUser($user)->allows('createColumn', $board))
                ->values();

            $workspaces = $user->workspaces()
                ->orderBy('name')
                ->get(['workspaces.id', 'workspaces.name']);

            $teamUsers = User::query()
                ->where('is_active', true)
                ->with('role')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'job_title', 'role_id']);

            $roles = Role::query()
                ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', 'super_admin'))
                ->orderBy('name')
                ->get();

            $aiSettings = AiSetting::current();
        }

        return view('livewire.voice-architect-drawer', [
            'canUseVoice' => $canUseVoice,
            'canCreateUsers' => $user && $user->hasPermission('users.create'),
            'editableBoards' => $editableBoards,
            'workspaces' => $workspaces,
            'teamUsers' => $teamUsers,
            'roles' => $roles,
            'themes' => BoardTheme::cases(),
            'priorities' => CardPriority::cases(),
            'boardPermissions' => BoardPermission::cases(),
            'aiEnabled' => $aiSettings?->is_enabled ?? true,
            'aiProvider' => $aiSettings?->provider ?? 'gapgpt',
        ]);
    }
}
