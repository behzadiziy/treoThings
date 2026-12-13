<?php

namespace App\Services;

use App\Enums\BoardTheme;
use App\Enums\LabelColor;
use App\Models\Board;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TrelloExportImportService
{
    public function exportJson(Board $board): array
    {
        $board->load([
            'labels',
            'columns' => fn ($q) => $q->ordered(),
            'columns.cards' => fn ($q) => $q->ordered()->with(['labels', 'checklists.items', 'subtasks']),
        ]);

        return [
            'format' => 'treothings-v1',
            'exported_at' => now()->toIso8601String(),
            'board' => [
                'title' => $board->title,
                'description' => $board->description,
                'theme' => $board->theme,
            ],
            'labels' => $board->labels->map(fn ($l) => [
                'name' => $l->name,
                'color' => $l->color,
            ])->values()->all(),
            'columns' => $board->columns->map(fn ($col) => [
                'title' => $col->title,
                'order' => $col->order,
                'color' => $col->color,
                'wip_limit' => $col->wip_limit,
                'archived' => $col->archived_at !== null,
                'cards' => $col->cards->map(fn ($card) => [
                    'title' => $card->title,
                    'notes' => $card->notes,
                    'order' => $card->order,
                    'is_done' => (bool) $card->is_done,
                    'priority' => $card->priority,
                    'start_date' => $card->start_date?->format('Y-m-d'),
                    'due_date' => $card->due_date?->format('Y-m-d'),
                    'archived' => $card->archived_at !== null,
                    'labels' => $card->labels->pluck('name')->values()->all(),
                    'checklists' => $card->checklists->map(fn ($cl) => [
                        'title' => $cl->title,
                        'items' => $cl->items->map(fn ($item) => [
                            'title' => $item->title,
                            'is_completed' => (bool) $item->is_completed,
                        ])->values()->all(),
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all(),
        ];
    }

    public function exportCsv(Board $board): string
    {
        $board->load([
            'columns' => fn ($q) => $q->ordered()->notArchive(),
            'columns.cards' => fn ($q) => $q->ordered()->notArchive()->with(['labels', 'assignees', 'subtasks']),
        ]);

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'List',
            'Card Title',
            'Status',
            'Priority',
            'Start Date',
            'Due Date',
            'Labels',
            'Assignees',
            'Subtasks Done/Total',
            'Notes',
        ]);

        foreach ($board->columns as $column) {
            foreach ($column->cards as $card) {
                $doneSubtasks = $card->subtasks->where('is_completed', true)->count();
                $totalSubtasks = $card->subtasks->count();

                fputcsv($handle, [
                    $column->title,
                    $card->title,
                    $card->is_done ? 'Done' : 'Open',
                    $card->priority ?? '',
                    $card->start_date?->format('Y-m-d') ?? '',
                    $card->due_date?->format('Y-m-d') ?? '',
                    $card->labels->pluck('name')->implode(', '),
                    $card->assignees->pluck('name')->implode(', '),
                    $totalSubtasks > 0 ? "{$doneSubtasks}/{$totalSubtasks}" : '',
                    $card->notes ?? '',
                ]);
            }
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    public function importTrelloJson(array $payload, User $owner, ?int $workspaceId = null): Board
    {
        if (($payload['format'] ?? null) === 'treothings-v1' && isset($payload['board'])) {
            return $this->importTreoThingsJson($payload, $owner, $workspaceId);
        }

        return DB::transaction(function () use ($payload, $owner, $workspaceId) {
            $board = $owner->ownedBoards()->create([
                'title' => mb_substr(trim((string) ($payload['name'] ?? 'Imported Trello Board')) ?: 'Imported Trello Board', 0, 255),
                'description' => $payload['desc'] ?? null,
                'theme' => BoardTheme::INDIGO->value,
                'workspace_id' => $workspaceId,
            ]);

            $trelloColorMap = [
                'green' => LabelColor::EMERALD->value,
                'yellow' => LabelColor::AMBER->value,
                'orange' => LabelColor::ORANGE->value,
                'red' => LabelColor::RED->value,
                'purple' => LabelColor::PURPLE->value,
                'blue' => LabelColor::INDIGO->value,
                'sky' => LabelColor::SKY->value,
                'pink' => LabelColor::PINK->value,
                'black' => LabelColor::SLATE->value,
            ];

            $labelMap = [];
            foreach ($payload['labels'] ?? [] as $tLabel) {
                $name = trim((string) ($tLabel['name'] ?? ''));
                $rawColor = (string) ($tLabel['color'] ?? 'indigo');
                $mappedColor = $trelloColorMap[$rawColor] ?? LabelColor::tryFrom($rawColor)?->value ?? LabelColor::INDIGO->value;
                if ($name === '') {
                    $name = ucfirst($rawColor);
                }

                $label = $board->labels()->firstOrCreate(
                    ['name' => mb_substr($name, 0, 50)],
                    ['color' => $mappedColor],
                );
                if (! empty($tLabel['id'])) {
                    $labelMap[$tLabel['id']] = $label->id;
                }
            }

            $listMap = [];
            $lists = collect($payload['lists'] ?? [])->sortBy('pos');
            foreach ($lists as $tList) {
                $col = $board->columns()->create([
                    'title' => mb_substr(trim((string) ($tList['name'] ?? 'List')) ?: 'List', 0, 255),
                    'owner_id' => $owner->id,
                    'archived_at' => ! empty($tList['closed']) ? now() : null,
                ]);
                if (! empty($tList['id'])) {
                    $listMap[$tList['id']] = $col;
                }
            }

            $checklistsById = collect($payload['checklists'] ?? [])->keyBy('id');

            $cards = collect($payload['cards'] ?? [])->sortBy('pos');
            foreach ($cards as $tCard) {
                $targetCol = $listMap[$tCard['idList'] ?? ''] ?? null;
                if (! $targetCol) {
                    continue;
                }

                $dueDate = null;
                if (! empty($tCard['due'])) {
                    try {
                        $dueDate = Carbon::parse($tCard['due'])->toDateString();
                    } catch (\Throwable) {
                        $dueDate = null;
                    }
                }

                $card = $targetCol->cards()->create([
                    'title' => mb_substr(trim((string) ($tCard['name'] ?? 'Untitled Card')) ?: 'Untitled Card', 0, 255),
                    'notes' => $tCard['desc'] ?: null,
                    'owner_id' => $owner->id,
                    'is_done' => (bool) ($tCard['dueComplete'] ?? false),
                    'due_date' => $dueDate,
                    'archived_at' => ! empty($tCard['closed']) ? now() : null,
                ]);

                $cardLabelIds = collect($tCard['idLabels'] ?? [])
                    ->map(fn ($tid) => $labelMap[$tid] ?? null)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                if (! empty($cardLabelIds)) {
                    $card->labels()->sync($cardLabelIds);
                }

                foreach ($tCard['idChecklists'] ?? [] as $tChecklistId) {
                    $tChecklist = $checklistsById->get($tChecklistId);
                    if (! $tChecklist) {
                        continue;
                    }

                    $checklist = $card->checklists()->create([
                        'title' => mb_substr(trim((string) ($tChecklist['name'] ?? 'Checklist')) ?: 'Checklist', 0, 120),
                    ]);

                    foreach (collect($tChecklist['checkItems'] ?? [])->sortBy('pos') as $tItem) {
                        $card->subtasks()->create([
                            'checklist_id' => $checklist->id,
                            'title' => mb_substr(trim((string) ($tItem['name'] ?? 'Item')) ?: 'Item', 0, 255),
                            'is_completed' => ($tItem['state'] ?? 'incomplete') === 'complete',
                        ]);
                    }
                }
            }

            return $board;
        });
    }

    private function importTreoThingsJson(array $payload, User $owner, ?int $workspaceId): Board
    {
        return DB::transaction(function () use ($payload, $owner, $workspaceId) {
            $b = $payload['board'];
            $board = $owner->ownedBoards()->create([
                'title' => mb_substr(trim((string) ($b['title'] ?? 'Imported Board')) ?: 'Imported Board', 0, 255),
                'description' => $b['description'] ?? null,
                'theme' => BoardTheme::tryFrom((string) ($b['theme'] ?? 'slate'))?->value ?? BoardTheme::SLATE->value,
                'workspace_id' => $workspaceId,
            ]);

            $labelMap = [];
            foreach ($payload['labels'] ?? [] as $l) {
                $label = $board->labels()->firstOrCreate(
                    ['name' => mb_substr((string) $l['name'], 0, 50)],
                    ['color' => LabelColor::tryFrom((string) ($l['color'] ?? 'indigo'))?->value ?? LabelColor::INDIGO->value],
                );
                $labelMap[$label->name] = $label->id;
            }

            foreach ($payload['columns'] ?? [] as $c) {
                $col = $board->columns()->create([
                    'title' => (string) ($c['title'] ?? 'List'),
                    'owner_id' => $owner->id,
                    'color' => $c['color'] ?? null,
                    'wip_limit' => $c['wip_limit'] ?? null,
                    'archived_at' => ! empty($c['archived']) ? now() : null,
                ]);

                foreach ($c['cards'] ?? [] as $cd) {
                    $card = $col->cards()->create([
                        'title' => (string) ($cd['title'] ?? 'Card'),
                        'notes' => $cd['notes'] ?? null,
                        'owner_id' => $owner->id,
                        'is_done' => (bool) ($cd['is_done'] ?? false),
                        'priority' => $cd['priority'] ?? null,
                        'start_date' => $cd['start_date'] ?? null,
                        'due_date' => $cd['due_date'] ?? null,
                        'archived_at' => ! empty($cd['archived']) ? now() : null,
                    ]);

                    $labelIds = collect($cd['labels'] ?? [])
                        ->map(fn ($name) => $labelMap[$name] ?? null)
                        ->filter()
                        ->values()
                        ->all();
                    if (! empty($labelIds)) {
                        $card->labels()->sync($labelIds);
                    }

                    foreach ($cd['checklists'] ?? [] as $cl) {
                        $checklist = $card->checklists()->create(['title' => (string) ($cl['title'] ?? 'Checklist')]);
                        foreach ($cl['items'] ?? [] as $item) {
                            $card->subtasks()->create([
                                'checklist_id' => $checklist->id,
                                'title' => (string) ($item['title'] ?? 'Item'),
                                'is_completed' => (bool) ($item['is_completed'] ?? false),
                            ]);
                        }
                    }
                }
            }

            return $board;
        });
    }
}
