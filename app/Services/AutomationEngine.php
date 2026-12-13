<?php

namespace App\Services;

use App\Enums\CardPriority;
use App\Models\Board;
use App\Models\BoardActivity;
use App\Models\BoardAutomation;
use App\Models\Card;
use App\Models\User;

class AutomationEngine
{
    private static int $depth = 0;

    public static function triggerLabels(): array
    {
        return [
            'card_moved_to_column' => __('Card moved to list'),
            'card_created_in_column' => __('Card created in list'),
            'card_marked_done' => __('Card marked done'),
            'label_added' => __('Label added to card'),
            'all_checklists_completed' => __('All checklist items completed'),
        ];
    }

    public static function actionLabels(): array
    {
        return [
            'move_to_column' => __('Move card to list'),
            'mark_done' => __('Mark card done'),
            'set_priority' => __('Set card priority'),
            'add_label' => __('Add label to card'),
            'assign_member' => __('Assign board member'),
            'add_comment' => __('Post comment on card'),
        ];
    }

    public function handle(
        string $triggerType,
        Board $board,
        Card $card,
        ?User $actor = null,
        array $context = []
    ): void {
        if (self::$depth >= 2) {
            return;
        }

        $rules = $board->automations()
            ->where('is_active', true)
            ->where('is_card_button', false)
            ->where('trigger_type', $triggerType)
            ->get();

        if ($rules->isEmpty()) {
            return;
        }

        self::$depth++;

        try {
            foreach ($rules as $rule) {
                $freshCard = $card->fresh();
                if (! $freshCard || $freshCard->archived_at !== null) {
                    continue;
                }

                if ($this->matchesTrigger($rule, $freshCard, $context)) {
                    $this->executeAction($rule, $board, $freshCard, $actor);
                }
            }
        } finally {
            self::$depth--;
        }
    }

    public function runCardButton(BoardAutomation $rule, Card $card, User $actor): void
    {
        if (! $rule->is_active) {
            return;
        }

        $this->executeAction($rule, $rule->board, $card, $actor);
    }

    private function matchesTrigger(BoardAutomation $rule, Card $card, array $context): bool
    {
        $config = $rule->trigger_config ?? [];

        return match ($rule->trigger_type) {
            'card_moved_to_column', 'card_created_in_column' => (int) ($config['column_id'] ?? 0) === (int) $card->column_id,
            'card_marked_done' => (bool) $card->is_done === true,
            'label_added' => (int) ($config['label_id'] ?? 0) === (int) ($context['label_id'] ?? 0),
            'all_checklists_completed' => $card->subtasks()->exists()
                && ! $card->subtasks()->where('is_completed', false)->exists(),
            default => false,
        };
    }

    private function executeAction(BoardAutomation $rule, Board $board, Card $card, ?User $actor): void
    {
        $config = $rule->action_config ?? [];
        $executed = false;

        switch ($rule->action_type) {
            case 'move_to_column':
                $targetColId = (int) ($config['column_id'] ?? 0);
                $targetColumn = $board->columns()->notArchive()->find($targetColId);
                if ($targetColumn && (int) $card->column_id !== $targetColumn->id) {
                    $card->column_id = $targetColumn->id;
                    $card->order = ((int) $targetColumn->cards()->max('order')) + 1;
                    $card->save();
                    $executed = true;
                }
                break;

            case 'mark_done':
                $targetDone = array_key_exists('is_done', $config) ? (bool) $config['is_done'] : true;
                if ((bool) $card->is_done !== $targetDone) {
                    $card->is_done = $targetDone;
                    $card->save();
                    $executed = true;
                }
                break;

            case 'set_priority':
                $priority = $config['priority'] ?? null;
                if ($priority && CardPriority::tryFrom($priority) !== null && $card->priority !== $priority) {
                    $card->priority = $priority;
                    $card->save();
                    $executed = true;
                }
                break;

            case 'add_label':
                $labelId = (int) ($config['label_id'] ?? 0);
                if ($board->labels()->whereKey($labelId)->exists()) {
                    $card->labels()->syncWithoutDetaching([$labelId]);
                    $executed = true;
                }
                break;

            case 'assign_member':
                $userId = (int) ($config['user_id'] ?? 0);
                if ($board->members()->contains('id', $userId)) {
                    $card->assignees()->syncWithoutDetaching([$userId]);
                    $executed = true;
                }
                break;

            case 'add_comment':
                $body = trim((string) ($config['body'] ?? ''));
                $author = $actor ?? $board->user;
                if ($body !== '' && $author !== null) {
                    $card->comments()->create([
                        'user_id' => $author->id,
                        'body' => $body,
                    ]);
                    $executed = true;
                }
                break;
        }

        if ($executed) {
            $rule->increment('runs_count');
            BoardActivity::record(
                $board,
                $card,
                $actor,
                'automation_ran',
                "Automation \"{$rule->name}\" ran on \"{$card->title}\"",
            );
        }
    }
}
