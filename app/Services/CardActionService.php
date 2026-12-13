<?php

namespace App\Services;

use App\Models\BoardActivity;
use App\Models\Card;
use App\Models\Column;
use App\Models\Subtask;
use App\Models\User;
use App\Notifications\CardWatchedActivityNotification;
use Illuminate\Support\Facades\DB;

class CardActionService
{
    public function __construct(private readonly AutomationEngine $automations) {}

    public function copyCard(
        Card $source,
        Column $targetColumn,
        User $actor,
        array $options = ['checklists' => true, 'labels' => true, 'assignees' => false]
    ): Card {
        $source->loadMissing(['checklists.items', 'subtasks', 'labels', 'assignees', 'column.board']);
        $targetBoard = $targetColumn->board;
        $sameBoard = (int) $source->column->board_id === (int) $targetBoard->id;

        $copy = DB::transaction(function () use ($source, $targetColumn, $actor, $options, $sameBoard, $targetBoard) {
            $card = $targetColumn->cards()->create([
                'title' => $source->title . ($source->is_template ? '' : ' (Copy)'),
                'notes' => $source->notes,
                'owner_id' => $actor->id,
                'is_done' => false,
                'priority' => $source->priority,
                'start_date' => $source->start_date,
                'due_date' => $source->due_date,
                'cover_type' => $source->cover_type === 'color' ? 'color' : 'none',
                'cover_value' => $source->cover_type === 'color' ? $source->cover_value : null,
                'cover_size' => $source->cover_size ?? 'header',
                'is_template' => false,
            ]);

            if (! empty($options['labels']) && $source->labels->isNotEmpty()) {
                if ($sameBoard) {
                    $card->labels()->sync($source->labels->pluck('id')->all());
                } else {
                    $mappedIds = [];
                    foreach ($source->labels as $srcLabel) {
                        $dstLabel = $targetBoard->labels()->firstOrCreate(
                            ['name' => $srcLabel->name],
                            ['color' => $srcLabel->color],
                        );
                        $mappedIds[] = $dstLabel->id;
                    }
                    $card->labels()->sync($mappedIds);
                }
            }

            if (! empty($options['assignees']) && $source->assignees->isNotEmpty()) {
                $allowedMemberIds = $targetBoard->members()->pluck('id')->all();
                $assigneeIds = $source->assignees->pluck('id')->intersect($allowedMemberIds)->all();
                if (! empty($assigneeIds)) {
                    $card->assignees()->sync($assigneeIds);
                }
            }

            if (! empty($options['checklists'])) {
                foreach ($source->checklists as $checklist) {
                    $newChecklist = $card->checklists()->create([
                        'title' => $checklist->title,
                        'order' => $checklist->order,
                    ]);

                    foreach ($checklist->items as $item) {
                        $card->subtasks()->create([
                            'checklist_id' => $newChecklist->id,
                            'title' => $item->title,
                            'is_completed' => false,
                            'order' => $item->order,
                        ]);
                    }
                }

                // Fallback for any legacy subtasks without checklist_id
                $orphans = $source->subtasks->whereNull('checklist_id');
                if ($orphans->isNotEmpty()) {
                    $defaultChecklist = $card->checklists()->firstOrCreate(['title' => 'Checklist']);
                    foreach ($orphans as $item) {
                        $card->subtasks()->create([
                            'checklist_id' => $defaultChecklist->id,
                            'title' => $item->title,
                            'is_completed' => false,
                            'order' => $item->order,
                        ]);
                    }
                }
            }

            return $card;
        });

        BoardActivity::record(
            $targetBoard,
            $copy,
            $actor,
            'card_copied',
            "{$actor->name} copied card \"{$copy->title}\" into {$targetColumn->title}",
        );

        return $copy;
    }

    public function moveCardToColumn(Card $card, Column $targetColumn, User $actor): Card
    {
        $card->loadMissing(['column.board', 'labels', 'assignees']);
        $sourceBoard = $card->column->board;
        $targetBoard = $targetColumn->board;
        $crossBoard = (int) $sourceBoard->id !== (int) $targetBoard->id;

        DB::transaction(function () use ($card, $targetColumn, $crossBoard, $targetBoard) {
            $card->column_id = $targetColumn->id;
            $card->order = ((int) $targetColumn->cards()->max('order')) + 1;
            $card->save();

            if ($crossBoard) {
                $mappedLabelIds = [];
                foreach ($card->labels as $srcLabel) {
                    $dstLabel = $targetBoard->labels()->firstOrCreate(
                        ['name' => $srcLabel->name],
                        ['color' => $srcLabel->color],
                    );
                    $mappedLabelIds[] = $dstLabel->id;
                }
                $card->labels()->sync($mappedLabelIds);

                $allowedMemberIds = $targetBoard->members()->pluck('id')->all();
                $card->assignees()->sync(
                    $card->assignees->pluck('id')->intersect($allowedMemberIds)->all(),
                );
            }
        });

        $card->refresh();

        BoardActivity::record(
            $targetBoard,
            $card,
            $actor,
            'card_moved',
            "{$actor->name} moved \"{$card->title}\" to {$targetColumn->title}",
        );

        $this->notifyWatchers(
            $card,
            $actor,
            "{$actor->name} moved \"{$card->title}\" to {$targetColumn->title}.",
        );

        $this->automations->handle('card_moved_to_column', $targetBoard, $card, $actor);

        return $card;
    }

    public function convertSubtaskToCard(Subtask $subtask, User $actor): Card
    {
        $sourceCard = $subtask->card()->with('column.board')->firstOrFail();
        $column = $sourceCard->column;
        $board = $column->board;

        $newCard = DB::transaction(function () use ($subtask, $column, $actor) {
            $created = $column->cards()->create([
                'title' => $subtask->title,
                'owner_id' => $actor->id,
                'is_done' => (bool) $subtask->is_completed,
            ]);

            $subtask->delete();

            return $created;
        });

        BoardActivity::record(
            $board,
            $newCard,
            $actor,
            'subtask_converted',
            "{$actor->name} converted checklist item \"{$newCard->title}\" to a card",
        );

        return $newCard;
    }

    public function notifyWatchers(Card $card, ?User $actor, string $summary): void
    {
        $card->loadMissing(['watchers', 'column.watchers', 'column.board']);
        $board = $card->column->board;

        $watcherUsers = $card->watchers
            ->concat($card->column->watchers)
            ->unique('id')
            ->reject(fn (User $u) => $actor !== null && $u->id === $actor->id);

        foreach ($watcherUsers as $watcher) {
            $watcher->notify(new CardWatchedActivityNotification($board, $card, $actor, $summary));
        }
    }
}
