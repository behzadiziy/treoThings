<?php

namespace App\Livewire;

use App\Enums\BoardVisibility;
use App\Models\Board;
use App\Models\Workspace;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

class BoardIndex extends Component
{
    public string $search = '';

    protected $listeners = [
        'board-updated' => '$refresh',
    ];

    public function toggleStar(int $boardId): void
    {
        $board = Board::findOrFail($boardId);
        $this->authorize('update', $board);

        $board->is_starred = ! $board->is_starred;
        $board->save();

        $this->dispatch(
            'toast',
            message: $board->is_starred ? __('Board starred.') : __('Board unstarred.'),
            type: 'info',
        );
    }

    #[Layout('layouts.app')]
    public function render()
    {
        $user = auth()->user();

        $ownedBoards = $user->ownedBoards()
            ->withCount([
                'columns' => fn ($q) => $q->notArchive(),
                'cards' => fn ($q) => $q->whereNull('cards.archived_at'),
            ])
            ->with(['users', 'workspace'])
            ->latest('updated_at')
            ->get();

        $sharedBoards = $user->boards()
            ->where('boards.owner_id', '!=', $user->id)
            ->withCount([
                'columns' => fn ($q) => $q->notArchive(),
                'cards' => fn ($q) => $q->whereNull('cards.archived_at'),
            ])
            ->with(['user', 'users', 'workspace'])
            ->latest('updated_at')
            ->get();

        $workspaces = Workspace::query()
            ->where('owner_id', $user->id)
            ->orWhereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->withCount('boards')
            ->orderBy('name')
            ->get();

        $workspaceIds = $workspaces->pluck('id')->all();
        $excludedIds = $ownedBoards->pluck('id')->merge($sharedBoards->pluck('id'))->all();

        $workspaceBoards = empty($workspaceIds)
            ? collect()
            : Board::query()
                ->whereIn('workspace_id', $workspaceIds)
                ->whereIn('visibility', [BoardVisibility::WORKSPACE->value, BoardVisibility::PUBLIC->value])
                ->whereNotIn('id', $excludedIds)
                ->withCount([
                    'columns' => fn ($q) => $q->notArchive(),
                    'cards' => fn ($q) => $q->whereNull('cards.archived_at'),
                ])
                ->with(['user', 'workspace'])
                ->latest('updated_at')
                ->get();

        $needle = mb_strtolower(trim($this->search));
        if ($needle !== '') {
            $filterFn = fn ($board) => Str::contains(
                mb_strtolower($board->title . ' ' . ($board->description ?? '')),
                $needle,
            );
            $ownedBoards = $ownedBoards->filter($filterFn)->values();
            $sharedBoards = $sharedBoards->filter($filterFn)->values();
            $workspaceBoards = $workspaceBoards->filter($filterFn)->values();
        }

        return view('livewire.board-index', [
            'starredBoards' => $ownedBoards->where('is_starred', true)->values(),
            'ownedBoards' => $ownedBoards,
            'sharedBoards' => $sharedBoards,
            'workspaceBoards' => $workspaceBoards,
            'workspaces' => $workspaces,
        ]);
    }
}
