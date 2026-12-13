<?php

namespace App\Livewire;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

class WorkspaceIndex extends Component
{
    public string $name = '';

    public string $description = '';

    public ?int $activeWorkspaceId = null;

    public string $memberEmail = '';

    public string $memberRole = WorkspaceRole::MEMBER->value;

    public function mount(): void
    {
        $first = $this->userWorkspaces()->first();
        $this->activeWorkspaceId = $first?->id;
    }

    public function createWorkspace(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $baseSlug = Str::slug($this->name) ?: 'workspace';
        $slug = $baseSlug . '-' . Str::lower(Str::random(5));

        $workspace = auth()->user()->ownedWorkspaces()->create([
            'name' => trim($this->name),
            'slug' => $slug,
            'description' => trim($this->description) !== '' ? trim($this->description) : null,
        ]);

        $this->activeWorkspaceId = $workspace->id;
        $this->reset(['name', 'description']);
        $this->dispatch('toast', message: __('Workspace created.'));
    }

    public function selectWorkspace(int $workspaceId): void
    {
        $workspace = Workspace::findOrFail($workspaceId);
        $this->authorize('view', $workspace);
        $this->activeWorkspaceId = $workspace->id;
    }

    public function addMember(): void
    {
        if (! $this->activeWorkspaceId) {
            return;
        }

        $workspace = Workspace::findOrFail($this->activeWorkspaceId);
        $this->authorize('manage', $workspace);

        $this->validate([
            'memberEmail' => ['required', 'email', 'max:255'],
            'memberRole' => ['required', Rule::enum(WorkspaceRole::class)],
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [mb_strtolower(trim($this->memberEmail))])->first();
        if (! $user) {
            $this->addError('memberEmail', __('No user found with this email.'));

            return;
        }

        if ($user->id === $workspace->owner_id) {
            $this->addError('memberEmail', __('User is already the workspace owner.'));

            return;
        }

        $workspace->users()->syncWithoutDetaching([
            $user->id => ['role' => $this->memberRole],
        ]);

        $this->reset(['memberEmail']);
        $this->memberRole = WorkspaceRole::MEMBER->value;
        $this->dispatch('toast', message: __('Added :name to :workspace.', ['name' => $user->name, 'workspace' => $workspace->name]));
    }

    public function updateMemberRole(int $userId, string $role): void
    {
        if (! $this->activeWorkspaceId) {
            return;
        }

        $workspace = Workspace::findOrFail($this->activeWorkspaceId);
        $this->authorize('manage', $workspace);

        validator(
            ['role' => $role],
            ['role' => ['required', Rule::enum(WorkspaceRole::class)]],
        )->validate();

        $workspace->users()->updateExistingPivot($userId, ['role' => $role]);
        $this->dispatch('toast', message: __('Workspace member role updated.'));
    }

    public function removeMember(int $userId): void
    {
        if (! $this->activeWorkspaceId) {
            return;
        }

        $workspace = Workspace::findOrFail($this->activeWorkspaceId);
        $this->authorize('manage', $workspace);

        $workspace->users()->detach($userId);
        $this->dispatch('toast', message: __('Member removed from workspace.'), type: 'info');
    }

    public function deleteWorkspace(int $workspaceId): void
    {
        $workspace = Workspace::findOrFail($workspaceId);
        $this->authorize('delete', $workspace);

        $workspace->delete();
        $this->activeWorkspaceId = $this->userWorkspaces()->first()?->id;
        $this->dispatch('toast', message: __('Workspace deleted.'), type: 'info');
    }

    #[Layout('layouts.app')]
    public function render()
    {
        $workspaces = $this->userWorkspaces();
        $activeWorkspace = $this->activeWorkspaceId
            ? $workspaces->firstWhere('id', $this->activeWorkspaceId)
            : $workspaces->first();

        if ($activeWorkspace) {
            $activeWorkspace->load([
                'owner',
                'users',
                'boards' => fn ($q) => $q->withCount([
                    'columns' => fn ($cq) => $cq->notArchive(),
                    'cards' => fn ($kq) => $kq->whereNull('cards.archived_at'),
                ])->latest('updated_at'),
            ]);
        }

        return view('livewire.workspace-index', [
            'workspaces' => $workspaces,
            'activeWorkspace' => $activeWorkspace,
            'canManageActive' => $activeWorkspace ? auth()->user()->can('manage', $activeWorkspace) : false,
            'canDeleteActive' => $activeWorkspace ? auth()->user()->can('delete', $activeWorkspace) : false,
            'roles' => WorkspaceRole::cases(),
        ]);
    }

    private function userWorkspaces()
    {
        $user = auth()->user();

        return Workspace::query()
            ->where('owner_id', $user->id)
            ->orWhereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->withCount(['boards', 'users'])
            ->orderBy('name')
            ->get();
    }
}
