<?php

namespace App\Services\AI;

use App\Enums\CardPriority;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use App\Services\AutomationEngine;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class WorkspaceAiService
{
    public function __construct(private readonly AiClient $ai) {}

    public function expandCard(Card $card, User $actor): array
    {
        Gate::forUser($actor)->authorize('updateCard', $card);

        $card->loadMissing(['column.board', 'checklists.items']);
        $board = $card->column->board;

        $systemPrompt = <<<'PROMPT'
You are a senior project manager helping expand a Kanban card in TreoThings.
Keep the language consistent with the card title/notes (Persian if Persian, English if English).
Return STRICT JSON:
{
  "notes": "Clear markdown description with objectives and acceptance criteria.",
  "checklists": [
    {
      "title": "Action Plan",
      "items": ["Concrete step 1", "Concrete step 2", "Concrete step 3"]
    }
  ]
}
PROMPT;

        $payload = [
            'board' => $board->title,
            'list' => $card->column->title,
            'title' => $card->title,
            'existing_notes' => $card->notes ?? '',
            'existing_checklists' => $card->checklists->pluck('title')->values()->all(),
        ];

        $raw = $this->ai->chatJson(
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $actor,
            'card_expand',
            $board->id,
        );

        $checklists = [];
        foreach ((array) ($raw['checklists'] ?? []) as $cl) {
            if (! is_array($cl)) {
                continue;
            }
            $items = array_values(array_filter(array_map(
                fn ($item) => mb_substr(trim((string) $item), 0, 255),
                (array) ($cl['items'] ?? []),
            )));
            if (empty($items)) {
                continue;
            }
            $checklists[] = [
                'title' => mb_substr(trim((string) ($cl['title'] ?? __('Checklist'))) ?: __('Checklist'), 0, 120),
                'items' => array_slice($items, 0, 12),
            ];
        }

        return [
            'notes' => trim((string) ($raw['notes'] ?? '')),
            'checklists' => array_slice($checklists, 0, 3),
        ];
    }

    public function improveCardNotes(Card $card, User $actor): string
    {
        Gate::forUser($actor)->authorize('updateCard', $card);

        $board = $card->column->board;
        $systemPrompt = <<<'PROMPT'
Rewrite and structure the card description into clean, concise Markdown with clear bullets/acceptance criteria.
Preserve all original facts and keep the same language (Persian or English) as the input.
Return STRICT JSON: {"notes": "..."}
PROMPT;

        $payload = [
            'title' => $card->title,
            'notes' => $card->notes ?? '',
        ];

        $raw = $this->ai->chatJson(
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $actor,
            'card_improve_notes',
            $board->id,
        );

        return trim((string) ($raw['notes'] ?? ($card->notes ?? '')));
    }

    public function suggestCardMetadata(Card $card, User $actor): array
    {
        Gate::forUser($actor)->authorize('updateCard', $card);

        $card->loadMissing(['column.board.labels', 'assignees', 'labels']);
        $board = $card->column->board;
        $members = $board->members();
        $allowedMemberIds = $members->pluck('id')->map(fn ($id) => (int) $id)->all();
        $allowedLabelIds = $board->labels->pluck('id')->map(fn ($id) => (int) $id)->all();

        $systemPrompt = <<<'PROMPT'
Suggest priority, due_date (YYYY-MM-DD or null), assignee_ids, and label_ids for this Kanban card based ONLY on the provided members and labels.
Keep "reason" concise and in the card's language.
Allowed priorities: low, medium, high, urgent, or null.
Return STRICT JSON:
{
  "priority": "high",
  "due_date": "YYYY-MM-DD",
  "assignee_ids": [],
  "label_ids": [],
  "reason": "Short explanation"
}
PROMPT;

        $payload = [
            'today' => now()->toDateString(),
            'title' => $card->title,
            'notes' => $card->notes ?? '',
            'column' => $card->column->title,
            'members' => $members->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'job_title' => $m->job_title,
            ])->values()->all(),
            'labels' => $board->labels->map(fn ($l) => [
                'id' => $l->id,
                'name' => $l->name,
            ])->values()->all(),
        ];

        $raw = $this->ai->chatJson(
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $actor,
            'card_suggest_metadata',
            $board->id,
        );

        $assigneeIds = array_values(array_intersect(
            array_map('intval', (array) ($raw['assignee_ids'] ?? [])),
            $allowedMemberIds,
        ));
        $labelIds = array_values(array_intersect(
            array_map('intval', (array) ($raw['label_ids'] ?? [])),
            $allowedLabelIds,
        ));

        return [
            'priority' => CardPriority::tryFrom((string) ($raw['priority'] ?? ''))?->value,
            'due_date' => $this->parseDateOrNull($raw['due_date'] ?? null),
            'assignee_ids' => $assigneeIds,
            'label_ids' => $labelIds,
            'reason' => trim((string) ($raw['reason'] ?? '')),
        ];
    }

    public function summarizeCardComments(Card $card, User $actor): array
    {
        $board = $card->column->board;
        Gate::forUser($actor)->authorize('show', $board);

        $comments = $card->comments()->with('user:id,name')->get();
        if ($comments->isEmpty()) {
            return [
                'summary' => __('No comments yet to summarize.'),
                'decisions' => [],
                'action_items' => [],
            ];
        }

        $systemPrompt = <<<'PROMPT'
Summarize the discussion thread on this Kanban card. Match the language of the discussion (Persian if Persian, English if English).
Return STRICT JSON:
{
  "summary": "2-3 sentence summary",
  "decisions": ["Key decision 1"],
  "action_items": ["Next step 1"]
}
PROMPT;

        $payload = [
            'card_title' => $card->title,
            'comments' => $comments->map(fn ($c) => [
                'author' => $c->user?->name ?? 'User',
                'at' => $c->created_at?->toDateTimeString(),
                'body' => $c->body,
            ])->all(),
        ];

        $raw = $this->ai->chatJson(
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $actor,
            'card_summarize_comments',
            $board->id,
        );

        return [
            'summary' => trim((string) ($raw['summary'] ?? '')),
            'decisions' => $this->cleanStringList($raw['decisions'] ?? []),
            'action_items' => $this->cleanStringList($raw['action_items'] ?? []),
        ];
    }

    public function triageInbox(Collection $items, Collection $editableColumns, User $actor): array
    {
        if (! $actor->hasPermission('ai.use')) {
            abort(403);
        }

        if ($items->isEmpty() || $editableColumns->isEmpty()) {
            return [];
        }

        $validItemIds = $items->pluck('id')->map(fn ($id) => (int) $id)->all();
        $columnsById = $editableColumns->keyBy('id');

        $systemPrompt = <<<'PROMPT'
Match each personal inbox task to the single best target Kanban column_id from `destinations`, and optionally suggest a priority (low, medium, high, urgent, or null).
Keep `reason` concise and in the task's language.
Return STRICT JSON:
{
  "suggestions": [
    {
      "item_id": 1,
      "column_id": 10,
      "priority": "medium",
      "reason": "Fits this project backlog"
    }
  ]
}
PROMPT;

        $payload = [
            'items' => $items->map(fn ($it) => [
                'item_id' => $it->id,
                'title' => $it->title,
                'notes' => $it->notes,
            ])->values()->all(),
            'destinations' => $editableColumns->map(fn ($col) => [
                'column_id' => $col->id,
                'board_title' => $col->board?->title,
                'column_title' => $col->title,
            ])->values()->all(),
        ];

        $raw = $this->ai->chatJson(
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $actor,
            'inbox_triage',
        );

        $result = [];
        foreach ((array) ($raw['suggestions'] ?? []) as $sug) {
            if (! is_array($sug)) {
                continue;
            }
            $itemId = (int) ($sug['item_id'] ?? 0);
            $columnId = (int) ($sug['column_id'] ?? 0);
            if (! in_array($itemId, $validItemIds, true) || ! $columnsById->has($columnId)) {
                continue;
            }
            /** @var Column $col */
            $col = $columnsById->get($columnId);
            $result[$itemId] = [
                'column_id' => $columnId,
                'board_title' => (string) ($col->board?->title ?? ''),
                'column_title' => (string) $col->title,
                'priority' => CardPriority::tryFrom((string) ($sug['priority'] ?? ''))?->value,
                'reason' => trim((string) ($sug['reason'] ?? '')),
            ];
        }

        return $result;
    }

    public function analyzeBoard(Board $board, User $actor): array
    {
        Gate::forUser($actor)->authorize('show', $board);

        $columns = $board->columns()
            ->ordered()
            ->notArchive()
            ->with(['cards' => fn ($q) => $q->notArchive()->with('assignees:id,name')])
            ->get();

        $allCards = $columns->flatMap->cards;
        $today = now()->startOfDay();
        $overdue = $allCards->filter(fn ($c) => ! $c->is_done && $c->due_date && $c->due_date->lt($today))->count();
        $unassigned = $allCards->filter(fn ($c) => ! $c->is_done && $c->assignees->isEmpty())->count();

        $colStats = $columns->map(fn ($col) => [
            'title' => $col->title,
            'total' => $col->cards->count(),
            'done' => $col->cards->where('is_done', true)->count(),
            'urgent_or_high' => $col->cards->whereIn('priority', ['urgent', 'high'])->count(),
        ])->values()->all();

        $workload = [];
        foreach ($allCards->where('is_done', false) as $c) {
            foreach ($c->assignees as $m) {
                $workload[$m->name] = ($workload[$m->name] ?? 0) + 1;
            }
        }

        $systemPrompt = <<<'PROMPT'
Analyze this Kanban board's health metrics and deliver a concise executive brief for the manager.
Reply in the same language as the board title / UI locale hint provided.
Allowed health_status: healthy, attention, at_risk.
Return STRICT JSON:
{
  "headline": "One-sentence executive summary",
  "health_status": "attention",
  "risks": ["Risk 1"],
  "bottlenecks": ["Bottleneck 1"],
  "recommendations": ["Concrete action 1"]
}
PROMPT;

        $payload = [
            'locale_hint' => app()->getLocale(),
            'board_title' => $board->title,
            'metrics' => [
                'total_cards' => $allCards->count(),
                'completed_cards' => $allCards->where('is_done', true)->count(),
                'overdue_cards' => $overdue,
                'unassigned_open_cards' => $unassigned,
            ],
            'columns' => $colStats,
            'active_workload_by_member' => $workload,
        ];

        $raw = $this->ai->chatJson(
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $actor,
            'board_analytics',
            $board->id,
        );

        $status = in_array($raw['health_status'] ?? '', ['healthy', 'attention', 'at_risk'], true)
            ? $raw['health_status']
            : 'attention';

        return [
            'headline' => trim((string) ($raw['headline'] ?? __('Board summary ready.'))),
            'health_status' => $status,
            'risks' => $this->cleanStringList($raw['risks'] ?? []),
            'bottlenecks' => $this->cleanStringList($raw['bottlenecks'] ?? []),
            'recommendations' => $this->cleanStringList($raw['recommendations'] ?? []),
        ];
    }

    public function generateAutomationRule(Board $board, string $instruction, User $actor): array
    {
        Gate::forUser($actor)->authorize('update', $board);

        $columns = $board->columns()->ordered()->notArchive()->get(['id', 'title']);
        $labels = $board->labels()->get(['id', 'name']);
        $members = $board->members();

        $allowedTriggers = array_merge(array_keys(AutomationEngine::triggerLabels()), ['card_button']);
        $allowedActions = array_keys(AutomationEngine::actionLabels());

        $systemPrompt = <<<'PROMPT'
Convert a natural-language Kanban automation request into valid BoardAutomation rule fields using ONLY IDs from the provided board context.
Return STRICT JSON:
{
  "name": "Short rule name",
  "is_card_button": false,
  "trigger_type": "card_moved_to_column",
  "trigger_column_id": null,
  "trigger_label_id": null,
  "action_type": "mark_done",
  "action_column_id": null,
  "action_priority": "high",
  "action_label_id": null,
  "action_user_id": null,
  "action_comment": ""
}
PROMPT;

        $payload = [
            'instruction' => trim($instruction),
            'allowed_triggers' => $allowedTriggers,
            'allowed_actions' => $allowedActions,
            'allowed_priorities' => CardPriority::values(),
            'columns' => $columns->map(fn ($c) => ['id' => $c->id, 'title' => $c->title])->all(),
            'labels' => $labels->map(fn ($l) => ['id' => $l->id, 'name' => $l->name])->all(),
            'members' => $members->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])->values()->all(),
        ];

        $raw = $this->ai->chatJson(
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $actor,
            'automation_builder',
            $board->id,
        );

        $isCardButton = (bool) ($raw['is_card_button'] ?? false) || ($raw['trigger_type'] ?? '') === 'card_button';
        $triggerType = in_array($raw['trigger_type'] ?? '', array_keys(AutomationEngine::triggerLabels()), true)
            ? $raw['trigger_type']
            : 'card_moved_to_column';
        $actionType = in_array($raw['action_type'] ?? '', $allowedActions, true)
            ? $raw['action_type']
            : 'mark_done';

        $validColIds = $columns->pluck('id')->all();
        $validLabelIds = $labels->pluck('id')->all();
        $validMemberIds = $members->pluck('id')->map(fn ($id) => (int) $id)->all();

        $triggerColId = in_array((int) ($raw['trigger_column_id'] ?? 0), $validColIds, true) ? (int) $raw['trigger_column_id'] : null;
        $triggerLabelId = in_array((int) ($raw['trigger_label_id'] ?? 0), $validLabelIds, true) ? (int) $raw['trigger_label_id'] : null;
        $actionColId = in_array((int) ($raw['action_column_id'] ?? 0), $validColIds, true) ? (int) $raw['action_column_id'] : null;
        $actionLabelId = in_array((int) ($raw['action_label_id'] ?? 0), $validLabelIds, true) ? (int) $raw['action_label_id'] : null;
        $actionUserId = in_array((int) ($raw['action_user_id'] ?? 0), $validMemberIds, true) ? (int) $raw['action_user_id'] : null;

        return [
            'name' => mb_substr(trim((string) ($raw['name'] ?? $instruction)) ?: __('AI Rule'), 0, 120),
            'is_card_button' => $isCardButton,
            'trigger_type' => $triggerType,
            'trigger_column_id' => $triggerColId,
            'trigger_label_id' => $triggerLabelId,
            'action_type' => $actionType,
            'action_column_id' => $actionColId,
            'action_priority' => CardPriority::tryFrom((string) ($raw['action_priority'] ?? ''))?->value ?? 'high',
            'action_label_id' => $actionLabelId,
            'action_user_id' => $actionUserId,
            'action_comment' => mb_substr(trim((string) ($raw['action_comment'] ?? '')), 0, 500),
        ];
    }

    public function askWorkspace(string $question, User $actor): array
    {
        if (! $actor->hasPermission('ai.use')) {
            abort(403);
        }

        $boards = $actor->accessibleBoards();
        $boardIds = $boards->pluck('id')->all();

        if (empty($boardIds)) {
            return [
                'answer' => __('You do not have any accessible boards or tasks yet.'),
                'matched_card_ids' => [],
            ];
        }

        $cards = Card::query()
            ->notArchive()
            ->whereHas('column', fn ($q) => $q->notArchive()->whereIn('board_id', $boardIds))
            ->with(['column.board:id,title', 'assignees:id,name'])
            ->latest('updated_at')
            ->limit(80)
            ->get();

        $allowedCardIds = $cards->pluck('id')->map(fn ($id) => (int) $id)->all();

        $systemPrompt = <<<'PROMPT'
Answer the user's question about their TreoThings workspace using ONLY the authorized boards and cards below.
Reply in the same language as the user's question (Persian if Persian, English if English).
Cite relevant card IDs in `matched_card_ids`.
Return STRICT JSON:
{
  "answer": "Concise direct answer",
  "matched_card_ids": [1, 2]
}
PROMPT;

        $payload = [
            'today' => now()->toDateString(),
            'question' => trim($question),
            'boards' => $boards->map(fn ($b) => ['id' => $b->id, 'title' => $b->title])->values()->all(),
            'cards' => $cards->map(fn ($c) => [
                'id' => $c->id,
                'board' => $c->column?->board?->title,
                'column' => $c->column?->title,
                'title' => $c->title,
                'priority' => $c->priority,
                'is_done' => (bool) $c->is_done,
                'due_date' => $c->due_date?->toDateString(),
                'assignees' => $c->assignees->pluck('name')->all(),
            ])->all(),
        ];

        $raw = $this->ai->chatJson(
            $systemPrompt,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $actor,
            'workspace_qa',
        );

        $matchedIds = array_values(array_intersect(
            array_map('intval', (array) ($raw['matched_card_ids'] ?? [])),
            $allowedCardIds,
        ));

        return [
            'answer' => trim((string) ($raw['answer'] ?? '')),
            'matched_card_ids' => array_slice($matchedIds, 0, 8),
        ];
    }

    private function parseDateOrNull(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function cleanStringList(mixed $items, int $limit = 6): array
    {
        $clean = [];
        foreach ((array) $items as $item) {
            $str = trim((string) $item);
            if ($str !== '') {
                $clean[] = mb_substr($str, 0, 300);
            }
            if (count($clean) >= $limit) {
                break;
            }
        }

        return $clean;
    }
}
