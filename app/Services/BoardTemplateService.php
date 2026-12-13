<?php

namespace App\Services;

use App\Models\Board;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BoardTemplateService
{
    public function starterTemplates(): array
    {
        return [
            'kanban-sprint' => [
                'name' => 'Software Sprint',
                'description' => 'Agile sprint workflow with backlog, in progress, review, and shipped lanes.',
                'theme' => 'indigo',
                'labels' => [
                    ['name' => 'Feature', 'color' => 'indigo'],
                    ['name' => 'Bug', 'color' => 'red'],
                    ['name' => 'Refactor', 'color' => 'sky'],
                ],
                'columns' => [
                    'Backlog' => [
                        ['title' => 'Define sprint scope & priorities', 'priority' => 'medium', 'labels' => ['Feature'], 'checklist' => ['Review backlog', 'Estimate tasks']],
                    ],
                    'In Progress' => [
                        ['title' => 'Build core API endpoints', 'priority' => 'high', 'labels' => ['Feature'], 'checklist' => ['Write migration', 'Add tests']],
                    ],
                    'Code Review' => [],
                    'Done' => [],
                ],
            ],
            'product-roadmap' => [
                'name' => 'Product Roadmap',
                'description' => 'Plan quarterly initiatives across Now, Next, Later, and Launched.',
                'theme' => 'sky',
                'labels' => [
                    ['name' => 'UX', 'color' => 'purple'],
                    ['name' => 'Growth', 'color' => 'emerald'],
                    ['name' => 'Infrastructure', 'color' => 'slate'],
                ],
                'columns' => [
                    'Ideas' => [
                        ['title' => 'Collect user feedback interviews', 'priority' => 'low', 'labels' => ['UX']],
                    ],
                    'Next Quarter' => [
                        ['title' => 'Self-serve team onboarding', 'priority' => 'high', 'labels' => ['Growth']],
                    ],
                    'In Development' => [],
                    'Launched' => [],
                ],
            ],
            'bug-tracker' => [
                'name' => 'Bug Tracker',
                'description' => 'Triage incoming issues from reproduction through fix verification.',
                'theme' => 'rose',
                'labels' => [
                    ['name' => 'Critical', 'color' => 'red'],
                    ['name' => 'UI/UX', 'color' => 'pink'],
                    ['name' => 'Backend', 'color' => 'amber'],
                ],
                'columns' => [
                    'Reported' => [
                        ['title' => 'Triage incoming error logs', 'priority' => 'high', 'labels' => ['Backend']],
                    ],
                    'Reproduced' => [],
                    'Fixing' => [],
                    'Verified' => [],
                ],
            ],
            'weekly-planner' => [
                'name' => 'Weekly Personal Planner',
                'description' => 'Organize your personal week day by day and clear priorities.',
                'theme' => 'emerald',
                'labels' => [
                    ['name' => 'Focus', 'color' => 'emerald'],
                    ['name' => 'Quick Win', 'color' => 'amber'],
                    ['name' => 'Personal', 'color' => 'indigo'],
                ],
                'columns' => [
                    'Inbox' => [
                        ['title' => 'Plan top 3 goals for this week', 'priority' => 'high', 'labels' => ['Focus']],
                    ],
                    'Today' => [],
                    'This Week' => [],
                    'Completed' => [],
                ],
            ],
        ];
    }

    public function createFromStarter(
        string $slug,
        User $owner,
        ?string $customTitle = null,
        ?int $workspaceId = null
    ): Board {
        $templates = $this->starterTemplates();
        $spec = $templates[$slug] ?? reset($templates);

        return DB::transaction(function () use ($spec, $owner, $customTitle, $workspaceId) {
            $board = $owner->ownedBoards()->create([
                'title' => trim($customTitle ?: $spec['name']),
                'description' => $spec['description'],
                'theme' => $spec['theme'],
                'workspace_id' => $workspaceId,
            ]);

            $labelMap = [];
            foreach ($spec['labels'] as $labelSpec) {
                $label = $board->labels()->create($labelSpec);
                $labelMap[$label->name] = $label->id;
            }

            foreach ($spec['columns'] as $colTitle => $cards) {
                $column = $board->columns()->create([
                    'title' => $colTitle,
                    'owner_id' => $owner->id,
                ]);

                foreach ($cards as $cardSpec) {
                    $card = $column->cards()->create([
                        'title' => $cardSpec['title'],
                        'priority' => $cardSpec['priority'] ?? null,
                        'owner_id' => $owner->id,
                    ]);

                    $labelIds = array_values(array_filter(array_map(
                        fn (string $name) => $labelMap[$name] ?? null,
                        $cardSpec['labels'] ?? [],
                    )));
                    if (! empty($labelIds)) {
                        $card->labels()->sync($labelIds);
                    }

                    if (! empty($cardSpec['checklist'])) {
                        $checklist = $card->checklists()->create(['title' => 'Checklist']);
                        foreach ($cardSpec['checklist'] as $itemTitle) {
                            $card->subtasks()->create([
                                'checklist_id' => $checklist->id,
                                'title' => $itemTitle,
                            ]);
                        }
                    }
                }
            }

            return $board;
        });
    }

    public function cloneBoard(
        Board $template,
        User $owner,
        string $newTitle,
        ?int $workspaceId = null
    ): Board {
        $template->loadMissing([
            'labels',
            'customFields',
            'columns' => fn ($q) => $q->ordered()->notArchive(),
            'columns.cards' => fn ($q) => $q->ordered()->notArchive(),
            'columns.cards.labels',
            'columns.cards.checklists.items',
            'columns.cards.customFieldValues',
        ]);

        return DB::transaction(function () use ($template, $owner, $newTitle, $workspaceId) {
            $board = $owner->ownedBoards()->create([
                'title' => trim($newTitle),
                'description' => $template->description,
                'theme' => $template->theme,
                'workspace_id' => $workspaceId,
                'is_template' => false,
            ]);

            $labelMap = [];
            foreach ($template->labels as $label) {
                $newLabel = $board->labels()->create([
                    'name' => $label->name,
                    'color' => $label->color,
                ]);
                $labelMap[$label->id] = $newLabel->id;
            }

            $fieldMap = [];
            foreach ($template->customFields as $field) {
                $newField = $board->customFields()->create([
                    'name' => $field->name,
                    'type' => $field->type,
                    'options' => $field->options,
                    'show_on_card' => $field->show_on_card,
                ]);
                $fieldMap[$field->id] = $newField->id;
            }

            foreach ($template->columns as $column) {
                $newColumn = $board->columns()->create([
                    'title' => $column->title,
                    'owner_id' => $owner->id,
                    'color' => $column->color,
                    'wip_limit' => $column->wip_limit,
                ]);

                foreach ($column->cards as $card) {
                    $newCard = $newColumn->cards()->create([
                        'title' => $card->title,
                        'notes' => $card->notes,
                        'owner_id' => $owner->id,
                        'is_done' => false,
                        'priority' => $card->priority,
                        'cover_type' => $card->cover_type === 'color' ? 'color' : 'none',
                        'cover_value' => $card->cover_type === 'color' ? $card->cover_value : null,
                        'cover_size' => $card->cover_size,
                    ]);

                    $mappedLabels = $card->labels
                        ->map(fn ($l) => $labelMap[$l->id] ?? null)
                        ->filter()
                        ->all();
                    if (! empty($mappedLabels)) {
                        $newCard->labels()->sync($mappedLabels);
                    }

                    foreach ($card->checklists as $checklist) {
                        $newChecklist = $newCard->checklists()->create([
                            'title' => $checklist->title,
                        ]);
                        foreach ($checklist->items as $item) {
                            $newCard->subtasks()->create([
                                'checklist_id' => $newChecklist->id,
                                'title' => $item->title,
                                'is_completed' => false,
                            ]);
                        }
                    }

                    foreach ($card->customFieldValues as $cfValue) {
                        $mappedFieldId = $fieldMap[$cfValue->custom_field_id] ?? null;
                        if ($mappedFieldId) {
                            $newCard->customFieldValues()->create([
                                'custom_field_id' => $mappedFieldId,
                                'value' => $cfValue->value,
                            ]);
                        }
                    }
                }
            }

            return $board;
        });
    }
}
