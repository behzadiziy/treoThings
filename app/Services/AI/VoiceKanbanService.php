<?php

namespace App\Services\AI;

use App\Enums\BoardPermission;
use App\Enums\BoardTheme;
use App\Enums\BoardVisibility;
use App\Enums\CardPriority;
use App\Enums\LabelColor;
use App\Enums\WorkspaceRole;
use App\Models\Board;
use App\Models\BoardActivity;
use App\Models\Role;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\BoardSharedNotification;
use App\Notifications\CardAssignedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VoiceKanbanService
{
    public function __construct(private readonly AiClient $ai) {}

    public function buildContextSnapshot(User $actor, ?int $currentBoardId = null): array
    {
        $boards = $actor->accessibleBoards()
            ->loadMissing(['columns' => fn ($q) => $q->ordered()->notArchive(), 'workspace']);

        $editableBoards = $boards
            ->filter(fn ($b) => $actor->can('createColumn', $b))
            ->values();

        $users = User::query()
            ->where('is_active', true)
            ->with('role')
            ->orderBy('name')
            ->get();

        $workspaces = Workspace::query()
            ->where('owner_id', $actor->id)
            ->orWhereHas('users', fn ($q) => $q->where('users.id', $actor->id)->whereIn('role', [WorkspaceRole::ADMIN->value, WorkspaceRole::MEMBER->value]))
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', 'super_admin'))
            ->orderBy('id')
            ->get();

        return [
            'today' => now()->toDateString(),
            'current_board_id' => $currentBoardId,
            'can_create_users' => $actor->hasPermission('users.create'),
            'can_create_boards' => $actor->hasPermission('boards.create'),
            'boards' => $editableBoards->map(fn ($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'columns' => $b->columns->pluck('title')->values()->all(),
                'workspace' => $b->workspace?->name,
            ])->all(),
            'workspaces' => $workspaces->map(fn ($w) => [
                'id' => $w->id,
                'name' => $w->name,
            ])->all(),
            'users' => $users->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'job_title' => $u->job_title,
                'aliases' => $u->aliases ?? [],
                'role' => $u->role?->slug ?? 'member',
            ])->all(),
            'roles' => $roles->map(fn ($r) => [
                'id' => $r->id,
                'slug' => $r->slug,
                'name' => $r->name,
            ])->all(),
        ];
    }

    public function planFromTranscript(string $transcript, User $actor, ?int $currentBoardId = null): array
    {
        if (! $actor->hasPermission('ai.voice_architect')) {
            abort(403);
        }

        $context = $this->buildContextSnapshot($actor, $currentBoardId);

        $systemPrompt = <<<'PROMPT'
You are TreoThings Voice-to-Kanban Architect. Convert a manager's voice transcript (Persian, English, or mixed) into a strict JSON execution plan for a Kanban board.

Rules:
1. Keep board titles, column names, card titles, notes, and checklist items in the same language as the user's instruction (Persian if they speak Persian, English if English).
2. Decide whether the project refers to an existing board in `boards` (set `board.action = "existing"` and `board.existing_board_id`) OR needs a new board (`board.action = "create"`). If `current_board_id` is set and the user does NOT name a different project, prefer that existing board.
3. For a new board, suggest sensible Kanban columns if the user didn't list specific ones (e.g., To Do, In Progress, Done in English or برای انجام, در حال انجام, انجام‌شده in Persian).
4. Match spoken people names against `users` (`name`, `job_title`, `aliases`). Put matched IDs in `assignee_ids` and always list mentioned names in `spoken_assignees`.
5. If `can_create_users` is true and a mentioned person does not exist in `users`, propose them inside `new_users` with a sensible `name`, temporary `email`, `job_title`, `aliases`, `role_slug` (`member` or `manager` or `viewer`), and `board_permission` (`Edit` or `View`). If `can_create_users` is false, leave `new_users` empty.
6. Interpret relative dates using `today` (YYYY-MM-DD). Allowed priorities: `low`, `medium`, `high`, `urgent`, or null. Allowed themes: `slate`, `indigo`, `sky`, `emerald`, `amber`, `rose`, `violet`. Allowed label colors: `slate`, `red`, `orange`, `amber`, `emerald`, `sky`, `indigo`, `purple`, `pink`.

Return STRICT JSON matching this exact shape:
{
  "summary": "Short confirmation sentence",
  "board": {
    "action": "create|existing",
    "existing_board_id": null,
    "title": "Board Title",
    "description": "",
    "theme": "indigo",
    "workspace_id": null
  },
  "columns": ["Column 1", "Column 2"],
  "new_users": [
    {
      "name": "Full Name",
      "email": "name@team.local",
      "job_title": "Developer",
      "aliases": ["FirstName"],
      "role_slug": "member",
      "board_permission": "Edit"
    }
  ],
  "cards": [
    {
      "title": "Card title",
      "column": "Column 1",
      "notes": "Markdown notes",
      "priority": "high",
      "start_date": null,
      "due_date": "YYYY-MM-DD",
      "labels": [{"name": "Backend", "color": "indigo"}],
      "checklists": [{"title": "Checklist", "items": ["Step 1", "Step 2"]}],
      "assignee_ids": [],
      "spoken_assignees": []
    }
  ]
}
PROMPT;

        $userPrompt = json_encode([
            'transcript' => trim($transcript),
            'context' => $context,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $raw = $this->ai->chatJson($systemPrompt, $userPrompt, $actor, 'voice_architect', $currentBoardId);

        return $this->normalizeBlueprint($raw, $actor, $currentBoardId);
    }

    public function executeBlueprint(array $blueprint, User $actor): array
    {
        if (! $actor->hasPermission('ai.voice_architect')) {
            abort(403);
        }

        return DB::transaction(function () use ($blueprint, $actor) {
            $createdUsers = [];
            $newUsersByName = [];

            // 1. Create approved new users if actor is allowed
            foreach ($blueprint['new_users'] ?? [] as $uSpec) {
                if (empty($uSpec['approved'])) {
                    continue;
                }

                if (! $actor->hasPermission('users.create')) {
                    abort(403);
                }

                $name = trim((string) ($uSpec['name'] ?? ''));
                $email = mb_strtolower(trim((string) ($uSpec['email'] ?? '')));
                if ($name === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();
                if ($existing) {
                    $newUsersByName[mb_strtolower($name)] = $existing;
                    foreach ((array) ($uSpec['aliases'] ?? []) as $alias) {
                        $newUsersByName[mb_strtolower(trim((string) $alias))] = $existing;
                    }
                    continue;
                }

                $requestedSlug = (string) ($uSpec['role_slug'] ?? 'member');
                if ($requestedSlug === 'super_admin' && ! $actor->isSuperAdmin()) {
                    $requestedSlug = 'member';
                }
                $role = Role::findBySlug($requestedSlug) ?? Role::findBySlug('member');

                $plainPassword = trim((string) ($uSpec['password'] ?? ''));
                if ($plainPassword === '') {
                    $plainPassword = Str::password(10, symbols: false);
                }

                $aliases = array_values(array_unique(array_filter(array_map(
                    'trim',
                    array_merge([$name], (array) ($uSpec['aliases'] ?? [])),
                ))));

                $createdUser = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($plainPassword),
                    'email_verified_at' => now(),
                    'role_id' => $role?->id,
                    'job_title' => filled($uSpec['job_title'] ?? null) ? trim((string) $uSpec['job_title']) : null,
                    'aliases' => $aliases,
                    'is_active' => true,
                    'created_by' => $actor->id,
                ]);

                $boardPerm = in_array($uSpec['board_permission'] ?? '', BoardPermission::values(), true)
                    ? $uSpec['board_permission']
                    : BoardPermission::EDIT->value;

                $createdUsers[] = [
                    'user' => $createdUser,
                    'role' => $role?->name ?? 'Member',
                    'password' => $plainPassword,
                    'board_permission' => $boardPerm,
                ];

                $newUsersByName[mb_strtolower($name)] = $createdUser;
                foreach ($aliases as $alias) {
                    $newUsersByName[mb_strtolower($alias)] = $createdUser;
                }
            }

            // 2. Resolve or create target board
            $boardSpec = $blueprint['board'] ?? [];
            $board = null;

            if (($boardSpec['action'] ?? 'create') === 'existing' && ! empty($boardSpec['existing_board_id'])) {
                $board = Board::findOrFail((int) $boardSpec['existing_board_id']);
                Gate::forUser($actor)->authorize('createColumn', $board);
            } else {
                if (! $actor->hasPermission('boards.create')) {
                    abort(403);
                }

                $workspaceId = ! empty($boardSpec['workspace_id']) ? (int) $boardSpec['workspace_id'] : null;
                if ($workspaceId !== null) {
                    $ws = Workspace::findOrFail($workspaceId);
                    $wsRole = $ws->userRole($actor);
                    if (! in_array($wsRole, [WorkspaceRole::ADMIN->value, WorkspaceRole::MEMBER->value], true)) {
                        abort(403);
                    }
                }

                $theme = BoardTheme::tryFrom((string) ($boardSpec['theme'] ?? 'indigo'))?->value ?? BoardTheme::INDIGO->value;
                $title = mb_substr(trim((string) ($boardSpec['title'] ?? __('New AI Project'))) ?: __('New AI Project'), 0, 255);

                $board = $actor->ownedBoards()->create([
                    'title' => $title,
                    'description' => filled($boardSpec['description'] ?? null) ? trim((string) $boardSpec['description']) : null,
                    'theme' => $theme,
                    'workspace_id' => $workspaceId,
                    'visibility' => $workspaceId !== null ? BoardVisibility::WORKSPACE->value : BoardVisibility::PRIVATE->value,
                ]);

                BoardActivity::record(
                    $board,
                    null,
                    $actor,
                    'board_created_ai',
                    "{$actor->name} created board \"{$board->title}\" with Voice AI",
                );
            }

            // 3. Ensure columns exist
            $existingCols = $board->columns()->ordered()->notArchive()->get();
            $columnsByTitle = [];
            foreach ($existingCols as $col) {
                $columnsByTitle[mb_strtolower(trim($col->title))] = $col;
            }

            $columnsCreated = 0;
            foreach ($blueprint['columns'] ?? [] as $colTitle) {
                $trimmed = mb_substr(trim((string) $colTitle), 0, 255);
                if ($trimmed === '') {
                    continue;
                }
                $key = mb_strtolower($trimmed);
                if (! isset($columnsByTitle[$key])) {
                    $newCol = $board->columns()->create([
                        'title' => $trimmed,
                        'owner_id' => $actor->id,
                    ]);
                    $columnsByTitle[$key] = $newCol;
                    $columnsCreated++;
                }
            }

            if (empty($columnsByTitle)) {
                $fallbackCol = $board->columns()->create([
                    'title' => __('To Do'),
                    'owner_id' => $actor->id,
                ]);
                $columnsByTitle[mb_strtolower($fallbackCol->title)] = $fallbackCol;
                $columnsCreated++;
            }

            $firstColumn = reset($columnsByTitle);

            // Share board with any newly created users right away
            $sharedPermissions = [];
            foreach ($createdUsers as $cu) {
                $u = $cu['user'];
                if ($u->id !== $board->owner_id && ! $board->users()->where('user_id', $u->id)->exists()) {
                    $board->users()->syncWithoutDetaching([
                        $u->id => ['permission' => $cu['board_permission']],
                    ]);
                    $u->notify(new BoardSharedNotification($board, $actor, $cu['board_permission']));
                    $sharedPermissions[$u->id] = true;
                }
            }

            // 4. Create cards, labels, checklists, and assignees
            $existingLabels = $board->labels()->get()->keyBy(fn ($l) => mb_strtolower($l->name));
            $cardsCreated = 0;

            foreach ($blueprint['cards'] ?? [] as $cardSpec) {
                $cardTitle = mb_substr(trim((string) ($cardSpec['title'] ?? '')), 0, 255);
                if ($cardTitle === '') {
                    continue;
                }

                $targetColTitle = trim((string) ($cardSpec['column'] ?? ''));
                if ($targetColTitle !== '') {
                    $colKey = mb_strtolower($targetColTitle);
                    if (! isset($columnsByTitle[$colKey])) {
                        $newCol = $board->columns()->create([
                            'title' => mb_substr($targetColTitle, 0, 255),
                            'owner_id' => $actor->id,
                        ]);
                        $columnsByTitle[$colKey] = $newCol;
                        $columnsCreated++;
                    }
                    $targetColumn = $columnsByTitle[$colKey];
                } else {
                    $targetColumn = $firstColumn;
                }

                $priority = CardPriority::tryFrom((string) ($cardSpec['priority'] ?? ''))?->value;
                $startDate = $this->parseSafeDate($cardSpec['start_date'] ?? null);
                $dueDate = $this->parseSafeDate($cardSpec['due_date'] ?? null);

                $card = $targetColumn->cards()->create([
                    'title' => $cardTitle,
                    'notes' => filled($cardSpec['notes'] ?? null) ? trim((string) $cardSpec['notes']) : null,
                    'owner_id' => $actor->id,
                    'priority' => $priority,
                    'start_date' => $startDate,
                    'due_date' => $dueDate,
                ]);
                $cardsCreated++;

                // Labels
                $labelIds = [];
                foreach ((array) ($cardSpec['labels'] ?? []) as $lblSpec) {
                    $lblName = is_array($lblSpec) ? trim((string) ($lblSpec['name'] ?? '')) : trim((string) $lblSpec);
                    if ($lblName === '') {
                        continue;
                    }
                    $lblKey = mb_strtolower($lblName);
                    if (! $existingLabels->has($lblKey)) {
                        $color = LabelColor::tryFrom((string) ($lblSpec['color'] ?? 'indigo'))?->value ?? LabelColor::INDIGO->value;
                        $createdLabel = $board->labels()->create([
                            'name' => mb_substr($lblName, 0, 50),
                            'color' => $color,
                        ]);
                        $existingLabels->put($lblKey, $createdLabel);
                    }
                    $labelIds[] = $existingLabels->get($lblKey)->id;
                }
                if (! empty($labelIds)) {
                    $card->labels()->sync($labelIds);
                }

                // Checklists & subtasks
                foreach ((array) ($cardSpec['checklists'] ?? []) as $clSpec) {
                    $items = is_array($clSpec) ? ($clSpec['items'] ?? []) : [];
                    if (empty($items)) {
                        continue;
                    }
                    $clTitle = is_array($clSpec) && filled($clSpec['title'] ?? null)
                        ? mb_substr(trim((string) $clSpec['title']), 0, 120)
                        : 'Checklist';
                    $checklist = $card->checklists()->create(['title' => $clTitle]);
                    foreach ($items as $itemTitle) {
                        $trimmedItem = trim((string) $itemTitle);
                        if ($trimmedItem !== '') {
                            $card->subtasks()->create([
                                'checklist_id' => $checklist->id,
                                'title' => mb_substr($trimmedItem, 0, 255),
                            ]);
                        }
                    }
                }

                // Assignees (both matched existing user IDs and spoken references to newly created users)
                $assigneeIds = collect($cardSpec['assignee_ids'] ?? [])
                    ->filter(fn ($id) => is_numeric($id))
                    ->map(fn ($id) => (int) $id)
                    ->all();

                foreach ((array) ($cardSpec['spoken_assignees'] ?? []) as $spoken) {
                    $needle = mb_strtolower(trim((string) $spoken));
                    if ($needle !== '' && isset($newUsersByName[$needle])) {
                        $assigneeIds[] = $newUsersByName[$needle]->id;
                    }
                }

                $assigneeIds = array_values(array_unique($assigneeIds));
                if (! empty($assigneeIds)) {
                    $validUsers = User::where('is_active', true)->whereIn('id', $assigneeIds)->get();
                    foreach ($validUsers as $assignee) {
                        if ($assignee->id !== $board->owner_id && ! $board->users()->where('user_id', $assignee->id)->exists()) {
                            $board->users()->syncWithoutDetaching([
                                $assignee->id => ['permission' => BoardPermission::EDIT->value],
                            ]);
                            if (! isset($sharedPermissions[$assignee->id])) {
                                $assignee->notify(new BoardSharedNotification($board, $actor, BoardPermission::EDIT->value));
                                $sharedPermissions[$assignee->id] = true;
                            }
                        }
                        $card->assignees()->syncWithoutDetaching([$assignee->id]);
                        if ($assignee->id !== $actor->id) {
                            $assignee->notify(new CardAssignedNotification($board, $card, $actor));
                        }
                    }
                }

                BoardActivity::record(
                    $board,
                    $card,
                    $actor,
                    'card_created_ai',
                    "{$actor->name} created card \"{$card->title}\" via Voice AI",
                );
            }

            return [
                'board' => $board->fresh(),
                'created_users' => $createdUsers,
                'columns_created' => $columnsCreated,
                'cards_created' => $cardsCreated,
            ];
        });
    }

    private function normalizeBlueprint(array $raw, User $actor, ?int $currentBoardId = null): array
    {
        $accessibleBoards = $actor->accessibleBoards()->filter(fn ($b) => $actor->can('createColumn', $b));
        $activeUsers = User::where('is_active', true)->get();

        $boardSpec = is_array($raw['board'] ?? null) ? $raw['board'] : [];
        $action = ($boardSpec['action'] ?? 'create') === 'existing' ? 'existing' : 'create';
        $existingBoardId = ! empty($boardSpec['existing_board_id']) ? (int) $boardSpec['existing_board_id'] : null;

        if ($action === 'existing') {
            $matchedBoard = $accessibleBoards->firstWhere('id', $existingBoardId);
            if (! $matchedBoard && $currentBoardId) {
                $matchedBoard = $accessibleBoards->firstWhere('id', $currentBoardId);
            }
            if ($matchedBoard) {
                $existingBoardId = $matchedBoard->id;
                $boardSpec['title'] = $matchedBoard->title;
            } else {
                $action = 'create';
                $existingBoardId = null;
            }
        }

        $theme = BoardTheme::tryFrom((string) ($boardSpec['theme'] ?? 'indigo'))?->value ?? BoardTheme::INDIGO->value;

        $columns = collect($raw['columns'] ?? [])
            ->map(fn ($c) => is_array($c) ? trim((string) ($c['title'] ?? '')) : trim((string) $c))
            ->filter()
            ->unique(fn ($c) => mb_strtolower($c))
            ->values()
            ->all();

        if ($action === 'create' && empty($columns)) {
            $columns = [__('To Do'), __('In Progress'), __('Done')];
        }

        $newUsers = [];
        if ($actor->hasPermission('users.create')) {
            foreach ((array) ($raw['new_users'] ?? []) as $idx => $u) {
                if (! is_array($u) || trim((string) ($u['name'] ?? '')) === '') {
                    continue;
                }
                $name = trim((string) $u['name']);
                $fallbackSlug = Str::slug($name) ?: ('user' . ($idx + 1));
                $email = trim((string) ($u['email'] ?? ''));
                if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $email = "{$fallbackSlug}@team.local";
                }
                $roleSlug = (string) ($u['role_slug'] ?? 'member');
                if ($roleSlug === 'super_admin' && ! $actor->isSuperAdmin()) {
                    $roleSlug = 'member';
                }

                $newUsers[] = [
                    'approved' => true,
                    'name' => $name,
                    'email' => mb_strtolower($email),
                    'job_title' => trim((string) ($u['job_title'] ?? '')),
                    'aliases' => array_values(array_filter(array_map('trim', (array) ($u['aliases'] ?? [])))),
                    'role_slug' => Role::where('slug', $roleSlug)->exists() ? $roleSlug : 'member',
                    'board_permission' => in_array($u['board_permission'] ?? '', BoardPermission::values(), true)
                        ? $u['board_permission']
                        : BoardPermission::EDIT->value,
                ];
            }
        }

        $cards = [];
        foreach ((array) ($raw['cards'] ?? []) as $cardSpec) {
            if (! is_array($cardSpec) || trim((string) ($cardSpec['title'] ?? '')) === '') {
                continue;
            }

            $assigneeIds = collect($cardSpec['assignee_ids'] ?? [])
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $activeUsers->contains('id', $id))
                ->values()
                ->all();

            $spoken = array_values(array_filter(array_map('trim', (array) ($cardSpec['spoken_assignees'] ?? []))));
            foreach ($spoken as $spokenName) {
                $matched = $this->fuzzyMatchUser($spokenName, $activeUsers);
                if ($matched && ! in_array($matched->id, $assigneeIds, true)) {
                    $assigneeIds[] = $matched->id;
                }
            }

            $colName = trim((string) ($cardSpec['column'] ?? ($columns[0] ?? __('To Do'))));
            if ($colName !== '' && ! collect($columns)->contains(fn ($c) => mb_strtolower($c) === mb_strtolower($colName))) {
                $columns[] = $colName;
            }

            $cards[] = [
                'title' => trim((string) $cardSpec['title']),
                'column' => $colName,
                'notes' => trim((string) ($cardSpec['notes'] ?? '')),
                'priority' => CardPriority::tryFrom((string) ($cardSpec['priority'] ?? ''))?->value ?? '',
                'start_date' => $this->parseSafeDate($cardSpec['start_date'] ?? null) ?? '',
                'due_date' => $this->parseSafeDate($cardSpec['due_date'] ?? null) ?? '',
                'labels' => (array) ($cardSpec['labels'] ?? []),
                'checklists' => (array) ($cardSpec['checklists'] ?? []),
                'assignee_ids' => array_values(array_unique($assigneeIds)),
                'spoken_assignees' => $spoken,
            ];
        }

        return [
            'summary' => trim((string) ($raw['summary'] ?? __('Plan ready for review.'))),
            'board' => [
                'action' => $action,
                'existing_board_id' => $existingBoardId,
                'title' => trim((string) ($boardSpec['title'] ?? __('New AI Project'))),
                'description' => trim((string) ($boardSpec['description'] ?? '')),
                'theme' => $theme,
                'workspace_id' => ! empty($boardSpec['workspace_id']) ? (int) $boardSpec['workspace_id'] : null,
            ],
            'columns' => $columns,
            'new_users' => $newUsers,
            'cards' => $cards,
        ];
    }

    private function fuzzyMatchUser(string $spokenName, $activeUsers): ?User
    {
        $needle = mb_strtolower(trim($spokenName));
        if ($needle === '') {
            return null;
        }

        $exactMatches = $activeUsers->filter(fn (User $u) => in_array($needle, $u->allVoiceNames(), true));
        if ($exactMatches->count() === 1) {
            return $exactMatches->first();
        }

        $partialMatches = $activeUsers->filter(function (User $u) use ($needle) {
            foreach ($u->allVoiceNames() as $candidate) {
                if ($candidate !== '' && (str_contains($candidate, $needle) || str_contains($needle, $candidate))) {
                    return true;
                }
            }

            return false;
        });

        return $partialMatches->count() === 1 ? $partialMatches->first() : null;
    }

    private function parseSafeDate($value): ?string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        try {
            return Carbon::parse($trimmed)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
