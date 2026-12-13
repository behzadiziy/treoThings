<?php

namespace App\Livewire;

use App\Enums\BoardPermission;
use App\Models\Board;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BoardSharedNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

class UserManagement extends Component
{
    public string $activeTab = 'users';

    public string $search = '';

    // Create User form
    public string $newName = '';

    public string $newEmail = '';

    public string $newPassword = '';

    public string $newJobTitle = '';

    public string $newAliasesInput = '';

    public string $newRoleId = '';

    public string $newBoardId = '';

    public string $newBoardPermission = BoardPermission::EDIT->value;

    // Edit User state
    public ?int $editingUserId = null;

    public string $editName = '';

    public string $editJobTitle = '';

    public string $editAliasesInput = '';

    public string $editRoleId = '';

    public bool $editIsActive = true;

    // Roles & Permissions manager
    public string $newRoleName = '';

    public string $newRoleDescription = '';

    public array $newRolePermissionIds = [];

    public ?int $editingRoleId = null;

    public array $editingRolePermissionIds = [];

    public function mount(): void
    {
        if (! auth()->user()->hasPermission('users.view')) {
            abort(403);
        }

        $memberRole = Role::findBySlug('member');
        $this->newRoleId = $memberRole ? (string) $memberRole->id : '';
    }

    public function createUser(): void
    {
        $actor = auth()->user();
        if (! $actor->hasPermission('users.create')) {
            abort(403);
        }

        $this->validate([
            'newName' => ['required', 'string', 'max:255'],
            'newEmail' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'newPassword' => ['required', 'string', 'min:6', 'max:255'],
            'newRoleId' => ['required', 'exists:roles,id'],
            'newJobTitle' => ['nullable', 'string', 'max:120'],
            'newAliasesInput' => ['nullable', 'string', 'max:500'],
            'newBoardId' => ['nullable', 'exists:boards,id'],
            'newBoardPermission' => ['required', Rule::enum(BoardPermission::class)],
        ]);

        $targetRole = Role::findOrFail((int) $this->newRoleId);
        if ($targetRole->slug === 'super_admin' && ! $actor->isSuperAdmin()) {
            abort(403);
        }

        $aliases = $this->parseAliases($this->newAliasesInput);

        $user = User::create([
            'name' => trim($this->newName),
            'email' => mb_strtolower(trim($this->newEmail)),
            'password' => Hash::make($this->newPassword),
            'email_verified_at' => now(),
            'role_id' => $targetRole->id,
            'job_title' => trim($this->newJobTitle) !== '' ? trim($this->newJobTitle) : null,
            'aliases' => $aliases,
            'is_active' => true,
            'created_by' => $actor->id,
        ]);

        if (filled($this->newBoardId)) {
            $board = Board::findOrFail((int) $this->newBoardId);
            if (! $actor->can('canShareThisBoard', $board) && ! $actor->hasPermission('boards.manage_any')) {
                abort(403);
            }
            $board->users()->syncWithoutDetaching([
                $user->id => ['permission' => $this->newBoardPermission],
            ]);
            $user->notify(new BoardSharedNotification($board, $actor, $this->newBoardPermission));
        }

        $this->reset(['newName', 'newEmail', 'newPassword', 'newJobTitle', 'newAliasesInput', 'newBoardId']);
        $this->dispatch('toast', message: __('Team user created successfully.'));
    }

    public function startEditUser(int $userId): void
    {
        $actor = auth()->user();
        if (! $actor->hasPermission('users.update')) {
            abort(403);
        }

        $target = User::with('role')->findOrFail($userId);
        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            abort(403);
        }

        $this->editingUserId = $target->id;
        $this->editName = $target->name;
        $this->editJobTitle = (string) ($target->job_title ?? '');
        $this->editAliasesInput = implode(', ', (array) ($target->aliases ?? []));
        $this->editRoleId = $target->role_id ? (string) $target->role_id : '';
        $this->editIsActive = (bool) $target->is_active;
    }

    public function cancelEditUser(): void
    {
        $this->editingUserId = null;
    }

    public function saveEditedUser(): void
    {
        $actor = auth()->user();
        if (! $actor->hasPermission('users.update') || ! $this->editingUserId) {
            abort(403);
        }

        $target = User::with('role')->findOrFail($this->editingUserId);
        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            abort(403);
        }

        $this->validate([
            'editName' => ['required', 'string', 'max:255'],
            'editJobTitle' => ['nullable', 'string', 'max:120'],
            'editAliasesInput' => ['nullable', 'string', 'max:500'],
            'editRoleId' => ['required', 'exists:roles,id'],
            'editIsActive' => ['boolean'],
        ]);

        $newRole = Role::findOrFail((int) $this->editRoleId);
        if ($newRole->slug === 'super_admin' && ! $actor->isSuperAdmin()) {
            abort(403);
        }

        if ($target->id === $actor->id && ! $this->editIsActive) {
            $this->addError('editIsActive', __('You cannot deactivate your own account.'));

            return;
        }

        $target->update([
            'name' => trim($this->editName),
            'job_title' => trim($this->editJobTitle) !== '' ? trim($this->editJobTitle) : null,
            'aliases' => $this->parseAliases($this->editAliasesInput),
            'role_id' => $newRole->id,
            'is_active' => $this->editIsActive,
        ]);

        $this->editingUserId = null;
        $this->dispatch('toast', message: __('User updated.'));
    }

    public function toggleUserActive(int $userId): void
    {
        $actor = auth()->user();
        if (! $actor->hasPermission('users.update')) {
            abort(403);
        }

        $target = User::findOrFail($userId);
        if ($target->id === $actor->id) {
            $this->dispatch('toast', message: __('You cannot deactivate your own account.'), type: 'error');

            return;
        }

        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            abort(403);
        }

        $target->update(['is_active' => ! $target->is_active]);
        $this->dispatch('toast', message: $target->is_active ? __('User activated.') : __('User deactivated.'), type: 'info');
    }

    public function deleteUser(int $userId): void
    {
        $actor = auth()->user();
        if (! $actor->hasPermission('users.delete')) {
            abort(403);
        }

        $target = User::with('role')->findOrFail($userId);
        if ($target->id === $actor->id) {
            $this->dispatch('toast', message: __('You cannot delete your own account.'), type: 'error');

            return;
        }

        if ($target->isSuperAdmin()) {
            if (! $actor->isSuperAdmin()) {
                abort(403);
            }

            $superAdminsCount = User::whereHas('role', fn ($q) => $q->where('slug', 'super_admin'))->count();
            if ($superAdminsCount <= 1) {
                $this->dispatch('toast', message: __('Cannot delete the last Super Admin user.'), type: 'error');

                return;
            }
        }

        $target->delete();
        $this->dispatch('toast', message: __('User removed.'), type: 'info');
    }

    public function createRole(): void
    {
        $actor = auth()->user();
        if (! $actor->hasPermission('roles.manage')) {
            abort(403);
        }

        $this->validate([
            'newRoleName' => ['required', 'string', 'max:100'],
            'newRoleDescription' => ['nullable', 'string', 'max:255'],
            'newRolePermissionIds' => ['array'],
            'newRolePermissionIds.*' => ['integer', 'exists:permissions,id'],
        ]);

        $baseSlug = Str::slug($this->newRoleName) ?: 'role';
        $slug = $baseSlug;
        if (Role::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        $role = Role::create([
            'slug' => $slug,
            'name' => trim($this->newRoleName),
            'description' => trim($this->newRoleDescription) !== '' ? trim($this->newRoleDescription) : null,
            'is_system' => false,
        ]);

        $role->permissions()->sync(array_map('intval', $this->newRolePermissionIds));

        $this->reset(['newRoleName', 'newRoleDescription', 'newRolePermissionIds']);
        $this->dispatch('toast', message: __('Role created.'));
    }

    public function startEditRole(int $roleId): void
    {
        if (! auth()->user()->hasPermission('roles.manage')) {
            abort(403);
        }

        $role = Role::with('permissions')->findOrFail($roleId);
        if ($role->slug === 'super_admin') {
            return;
        }

        $this->editingRoleId = $role->id;
        $this->editingRolePermissionIds = $role->permissions->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function saveRolePermissions(): void
    {
        if (! auth()->user()->hasPermission('roles.manage') || ! $this->editingRoleId) {
            abort(403);
        }

        $role = Role::findOrFail($this->editingRoleId);
        if ($role->slug === 'super_admin') {
            abort(403);
        }

        $validIds = Permission::whereIn('id', array_map('intval', $this->editingRolePermissionIds))->pluck('id')->all();
        $role->permissions()->sync($validIds);

        $this->editingRoleId = null;
        $this->dispatch('toast', message: __('Role permissions updated.'));
    }

    public function deleteRole(int $roleId): void
    {
        if (! auth()->user()->hasPermission('roles.manage')) {
            abort(403);
        }

        $role = Role::findOrFail($roleId);
        if ($role->is_system) {
            $this->dispatch('toast', message: __('System roles cannot be deleted.'), type: 'error');

            return;
        }

        if ($role->users()->exists()) {
            $this->dispatch('toast', message: __('Reassign users before deleting this role.'), type: 'error');

            return;
        }

        $role->delete();
        $this->dispatch('toast', message: __('Role deleted.'), type: 'info');
    }

    #[Layout('layouts.app')]
    public function render()
    {
        $actor = auth()->user();

        $usersQuery = User::query()->with('role')->orderBy('name');
        $term = trim($this->search);
        if ($term !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
            $like = '%' . $escaped . '%';
            $usersQuery->where(function ($q) use ($like) {
                $q->where('name', 'ILIKE', $like)
                    ->orWhere('email', 'ILIKE', $like)
                    ->orWhere('job_title', 'ILIKE', $like);
            });
        }

        $roles = Role::with('permissions')->withCount('users')->orderBy('id')->get();
        $assignableRoles = $actor->isSuperAdmin()
            ? $roles
            : $roles->where('slug', '!=', 'super_admin')->values();

        return view('livewire.user-management', [
            'users' => $usersQuery->get(),
            'roles' => $roles,
            'assignableRoles' => $assignableRoles,
            'permissionGroups' => Permission::orderBy('id')->get()->groupBy('group'),
            'shareableBoards' => $actor->accessibleBoards()->filter(fn ($b) => $actor->can('canShareThisBoard', $b)),
            'canCreateUsers' => $actor->hasPermission('users.create'),
            'canEditUsers' => $actor->hasPermission('users.update'),
            'canDeleteUsers' => $actor->hasPermission('users.delete'),
            'canManageRoles' => $actor->hasPermission('roles.manage'),
            'boardPermissions' => BoardPermission::values(),
        ]);
    }

    private function parseAliases(string $input): array
    {
        if (trim($input) === '') {
            return [];
        }

        $parts = preg_split('/[,،]+/u', $input) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $parts))));
    }
}
