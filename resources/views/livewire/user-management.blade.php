<div>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 dark:text-white leading-tight">
                    {{ __('Users & Roles') }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Manage team members, job titles, voice aliases, and role permissions.') }}
                </p>
            </div>

            <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 border border-slate-200 dark:border-slate-700">
                <button type="button" wire:click="$set('activeTab', 'users')"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $activeTab === 'users' ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-indigo-300 shadow-sm' : 'text-slate-600 dark:text-slate-300' }}">
                    {{ __('Team Users (:count)', ['count' => $users->count()]) }}
                </button>
                <button type="button" wire:click="$set('activeTab', 'roles')"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $activeTab === 'roles' ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-indigo-300 shadow-sm' : 'text-slate-600 dark:text-slate-300' }}">
                    {{ __('Roles & Permissions (:count)', ['count' => $roles->count()]) }}
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if ($activeTab === 'users')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                @if ($canCreateUsers)
                    <div class="lg:col-span-4">
                        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Create New User') }}</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Add teammates directly and set their role and voice aliases.') }}</p>
                            </div>

                            <form wire:submit="createUser" class="space-y-3">
                                <div>
                                    <x-input-label for="new-user-name" :value="__('Name')" />
                                    <x-text-input id="new-user-name" wire:model="newName" dir="auto" class="w-full mt-1" placeholder="{{ __('e.g. Sara Karimi') }}" />
                                    <x-input-error :messages="$errors->get('newName')" class="mt-1" />
                                </div>

                                <div>
                                    <x-input-label for="new-user-email" :value="__('Email')" />
                                    <x-text-input id="new-user-email" type="email" dir="ltr" wire:model="newEmail" class="w-full mt-1" placeholder="sara@company.com" />
                                    <x-input-error :messages="$errors->get('newEmail')" class="mt-1" />
                                </div>

                                <div>
                                    <x-input-label for="new-user-pass" :value="__('Password')" />
                                    <x-text-input id="new-user-pass" type="password" dir="ltr" wire:model="newPassword" class="w-full mt-1" />
                                    <x-input-error :messages="$errors->get('newPassword')" class="mt-1" />
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <x-input-label for="new-user-role" :value="__('System Role')" />
                                        <x-select id="new-user-role" wire:model="newRoleId" class="mt-1">
                                            @foreach ($assignableRoles as $roleOpt)
                                                <option value="{{ $roleOpt->id }}">{{ __($roleOpt->name) }}</option>
                                            @endforeach
                                        </x-select>
                                    </div>
                                    <div>
                                        <x-input-label for="new-user-title" :value="__('Job Title')" />
                                        <x-text-input id="new-user-title" wire:model="newJobTitle" dir="auto" class="w-full mt-1" placeholder="{{ __('e.g. Backend Dev') }}" />
                                    </div>
                                </div>

                                <div>
                                    <x-input-label for="new-user-aliases" :value="__('Voice Aliases (comma-separated)')" />
                                    <x-text-input id="new-user-aliases" wire:model="newAliasesInput" dir="auto" class="w-full mt-1" placeholder="{{ __('e.g. Sara, Sara UI, سارا') }}" />
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ __('Used by Voice AI when matching spoken names.') }}</p>
                                </div>

                                @if ($shareableBoards->isNotEmpty())
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                        <div class="sm:col-span-2">
                                            <x-input-label for="new-user-board" :value="__('Assign to Board (optional)')" />
                                            <x-select id="new-user-board" wire:model="newBoardId" class="mt-1 text-xs">
                                                <option value="">{{ __('No initial board') }}</option>
                                                @foreach ($shareableBoards as $sb)
                                                    <option value="{{ $sb->id }}">{{ $sb->title }}</option>
                                                @endforeach
                                            </x-select>
                                        </div>
                                        <div>
                                            <x-input-label for="new-user-perm" :value="__('Permission')" />
                                            <x-select id="new-user-perm" wire:model="newBoardPermission" class="mt-1 text-xs">
                                                @foreach ($boardPermissions as $bp)
                                                    <option value="{{ $bp }}">{{ __($bp) }}</option>
                                                @endforeach
                                            </x-select>
                                        </div>
                                    </div>
                                @endif

                                <x-primary-button class="w-full justify-center">{{ __('Create User') }}</x-primary-button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="{{ $canCreateUsers ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-4">
                    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Team Directory') }}</h3>
                            <x-text-input wire:model.live.debounce.200ms="search" placeholder="{{ __('Search users by name, email, or title...') }}" dir="auto" class="sm:w-72 py-1.5 text-xs" />
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($users as $member)
                                <div class="py-3.5 space-y-3" wire:key="dir-user-{{ $member->id }}">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="size-9 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-bold text-sm flex items-center justify-center shrink-0">
                                                {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-sm text-slate-900 dark:text-white truncate" dir="auto">{{ $member->name }}</span>
                                                    @if ($member->role)
                                                        <span class="rounded-full bg-indigo-50 dark:bg-indigo-950/70 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300">
                                                            {{ __($member->role->name) }}
                                                        </span>
                                                    @endif
                                                    @if ($member->is_active === false)
                                                        <span class="rounded-full bg-rose-100 dark:bg-rose-950/70 px-2 py-0.5 text-[10px] font-semibold text-rose-700 dark:text-rose-300">
                                                            {{ __('Inactive') }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                                    <span dir="ltr">{{ $member->email }}</span>
                                                    @if ($member->job_title)
                                                        &middot; <span dir="auto">{{ $member->job_title }}</span>
                                                    @endif
                                                </p>
                                                @if (! empty($member->aliases))
                                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 truncate mt-0.5" dir="auto">
                                                        {{ __('Aliases:') }} {{ implode(', ', $member->aliases) }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($canEditUsers || $canDeleteUsers)
                                            <div class="flex items-center gap-2 shrink-0">
                                                @if ($canEditUsers && (! $member->isSuperAdmin() || auth()->user()->isSuperAdmin()))
                                                    <button type="button" wire:click="startEditUser({{ $member->id }})"
                                                        class="rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-indigo-400">
                                                        {{ __('Edit') }}
                                                    </button>
                                                    @if ($member->id !== auth()->id())
                                                        <button type="button" wire:click="toggleUserActive({{ $member->id }})"
                                                            class="text-xs font-medium text-amber-600 dark:text-amber-400 hover:underline">
                                                            {{ $member->is_active ? __('Deactivate') : __('Activate') }}
                                                        </button>
                                                    @endif
                                                @endif
                                                @if ($canDeleteUsers && $member->id !== auth()->id() && (! $member->isSuperAdmin() || auth()->user()->isSuperAdmin()))
                                                    <button type="button" wire:click="deleteUser({{ $member->id }})"
                                                        class="text-xs font-medium text-rose-600 dark:text-rose-400 hover:underline">
                                                        {{ __('Delete') }}
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    @if ($editingUserId === $member->id)
                                        <form wire:submit="saveEditedUser" class="rounded-xl border border-indigo-200 dark:border-indigo-800 bg-slate-50 dark:bg-slate-800/50 p-3.5 space-y-3">
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                                <div>
                                                    <x-input-label :value="__('Name')" />
                                                    <x-text-input wire:model="editName" dir="auto" class="w-full mt-1 py-1 text-xs" />
                                                </div>
                                                <div>
                                                    <x-input-label :value="__('Job Title')" />
                                                    <x-text-input wire:model="editJobTitle" dir="auto" class="w-full mt-1 py-1 text-xs" />
                                                </div>
                                                <div>
                                                    <x-input-label :value="__('System Role')" />
                                                    <x-select wire:model="editRoleId" class="mt-1 py-1 text-xs">
                                                        @foreach ($assignableRoles as $roleOpt)
                                                            <option value="{{ $roleOpt->id }}">{{ __($roleOpt->name) }}</option>
                                                        @endforeach
                                                    </x-select>
                                                </div>
                                            </div>
                                            <div>
                                                <x-input-label :value="__('Voice Aliases (comma-separated)')" />
                                                <x-text-input wire:model="editAliasesInput" dir="auto" class="w-full mt-1 py-1 text-xs" />
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                                    <input type="checkbox" wire:model="editIsActive" class="rounded border-slate-300 text-indigo-600" />
                                                    <span>{{ __('Active account') }}</span>
                                                </label>
                                                <div class="flex items-center gap-2">
                                                    <x-secondary-button type="button" wire:click="cancelEditUser" class="py-1 text-xs">{{ __('Cancel') }}</x-secondary-button>
                                                    <x-primary-button class="py-1 text-xs">{{ __('Save') }}</x-primary-button>
                                                </div>
                                            </div>
                                            <x-input-error :messages="$errors->get('editIsActive')" />
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <p class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('No matching users found.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @else
            <!-- Roles & Permissions Tab -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                @if ($canManageRoles)
                    <div class="lg:col-span-4">
                        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Create Custom Role') }}</h3>
                            <form wire:submit="createRole" class="space-y-3">
                                <div>
                                    <x-input-label :value="__('Role Name')" />
                                    <x-text-input wire:model="newRoleName" dir="auto" class="w-full mt-1" placeholder="{{ __('e.g. Product Lead') }}" />
                                    <x-input-error :messages="$errors->get('newRoleName')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label :value="__('Description (optional)')" />
                                    <x-textarea wire:model="newRoleDescription" rows="2" dir="auto" class="w-full mt-1" />
                                </div>

                                <div class="space-y-2 max-h-64 overflow-y-auto kanban-scroll pe-1">
                                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('Permissions') }}</p>
                                    @foreach ($permissionGroups as $group => $perms)
                                        <div class="space-y-1">
                                            <p class="text-[10px] font-bold uppercase text-slate-400">{{ __($group) }}</p>
                                            @foreach ($perms as $perm)
                                                <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                                    <input type="checkbox" value="{{ $perm->id }}" wire:model="newRolePermissionIds"
                                                        class="rounded border-slate-300 text-indigo-600" />
                                                    <span>{{ __($perm->name) }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>

                                <x-primary-button class="w-full justify-center">{{ __('Create Role') }}</x-primary-button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="{{ $canManageRoles ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-4">
                    @foreach ($roles as $role)
                        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-3" wire:key="role-{{ $role->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ __($role->name) }}</h4>
                                        @if ($role->is_system)
                                            <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:text-slate-300">
                                                {{ __('System') }}
                                            </span>
                                        @endif
                                        <span class="text-xs text-slate-400">{{ __(':count users', ['count' => $role->users_count]) }}</span>
                                    </div>
                                    @if ($role->description)
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __($role->description) }}</p>
                                    @endif
                                </div>

                                @if ($canManageRoles && $role->slug !== 'super_admin')
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="startEditRole({{ $role->id }})"
                                            class="rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1 text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:border-indigo-400">
                                            {{ __('Edit Permissions') }}
                                        </button>
                                        @if (! $role->is_system)
                                            <button type="button" wire:click="deleteRole({{ $role->id }})"
                                                class="text-xs text-rose-600 dark:text-rose-400 hover:underline">
                                                {{ __('Delete') }}
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                @if ($role->slug === 'super_admin')
                                    <span class="rounded-md bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-300">
                                        {{ __('All system permissions') }}
                                    </span>
                                @else
                                    @forelse ($role->permissions as $perm)
                                        <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] text-slate-700 dark:text-slate-300">
                                            {{ __($perm->name) }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-slate-400">{{ __('No permissions assigned.') }}</span>
                                    @endforelse
                                @endif
                            </div>

                            @if ($editingRoleId === $role->id)
                                <form wire:submit="saveRolePermissions" class="pt-3 border-t border-slate-200 dark:border-slate-700 space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                        @foreach ($permissionGroups as $group => $perms)
                                            @foreach ($perms as $perm)
                                                <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                                    <input type="checkbox" value="{{ $perm->id }}" wire:model="editingRolePermissionIds"
                                                        class="rounded border-slate-300 text-indigo-600" />
                                                    <span>{{ __($perm->name) }}</span>
                                                </label>
                                            @endforeach
                                        @endforeach
                                    </div>
                                    <div class="flex justify-end gap-2">
                                        <x-secondary-button type="button" wire:click="$set('editingRoleId', null)" class="py-1 text-xs">{{ __('Cancel') }}</x-secondary-button>
                                        <x-primary-button class="py-1 text-xs">{{ __('Save Permissions') }}</x-primary-button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
