<div>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-slate-900 dark:text-white leading-tight">
                {{ __('Workspaces') }}
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                {{ __('Group team boards into shared workspaces with Admin, Member, and Observer roles.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left column: Create + List -->
        <div class="lg:col-span-4 space-y-6">
            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-3">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Create Workspace') }}</h3>
                <form wire:submit="createWorkspace" class="space-y-3">
                    <div>
                        <x-text-input wire:model="name" placeholder="{{ __('Workspace name (e.g. Engineering)') }}" dir="auto" class="w-full" />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <x-textarea wire:model="description" rows="2" placeholder="{{ __('Optional description...') }}" dir="auto" class="w-full" />
                    </div>
                    <x-primary-button class="w-full justify-center">{{ __('Create Workspace') }}</x-primary-button>
                </form>
            </div>

            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-2">
                <h3 class="px-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('Your Workspaces (:count)', ['count' => $workspaces->count()]) }}
                </h3>
                @forelse ($workspaces as $ws)
                    <button type="button" wire:click="selectWorkspace({{ $ws->id }})"
                        class="w-full text-start rounded-lg px-3 py-2.5 flex items-center justify-between transition {{ $activeWorkspace?->id === $ws->id ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-semibold' : 'hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200' }}">
                        <span class="truncate" dir="auto">{{ $ws->name }}</span>
                        <span class="text-xs text-slate-400 shrink-0">{{ __(':count boards', ['count' => $ws->boards_count]) }}</span>
                    </button>
                @empty
                    <p class="px-2 py-4 text-xs text-slate-500 dark:text-slate-400">{{ __('No workspaces yet.') }}</p>
                @endforelse
            </div>
        </div>

        <!-- Right column: Active Workspace Details -->
        <div class="lg:col-span-8">
            @if ($activeWorkspace)
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
                    <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900 dark:text-white" dir="auto">{{ $activeWorkspace->name }}</h3>
                            @if ($activeWorkspace->description)
                                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1" dir="auto">{{ $activeWorkspace->description }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button"
                                onclick="Livewire.dispatch('openModal', { component: 'modals.create-board', arguments: { workspaceId: {{ $activeWorkspace->id }} } })"
                                class="rounded-lg bg-indigo-600 hover:bg-indigo-500 px-3 py-1.5 text-xs font-semibold text-white transition">
                                {{ __('+ New Board Here') }}
                            </button>
                            @if ($canDeleteActive)
                                <button type="button" wire:click="deleteWorkspace({{ $activeWorkspace->id }})"
                                    class="rounded-lg border border-rose-300 dark:border-rose-800 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition">
                                    {{ __('Delete') }}
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- Workspace Boards -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            {{ __('Boards in :name (:count)', ['name' => $activeWorkspace->name, 'count' => $activeWorkspace->boards->count()]) }}
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @forelse ($activeWorkspace->boards as $wsBoard)
                                <a href="{{ route('boards.show', $wsBoard) }}" wire:navigate
                                    class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden hover:border-indigo-400 transition block">
                                    <div class="h-1.5 {{ $wsBoard->themeEnum()->accentBarClasses() }}"></div>
                                    <div class="p-4 space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-sm text-slate-900 dark:text-white truncate" dir="auto">{{ $wsBoard->title }}</span>
                                            <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[10px] font-medium text-slate-600 dark:text-slate-300 shrink-0">
                                                {{ $wsBoard->visibilityEnum()->label() }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ $wsBoard->columns_count }} {{ $wsBoard->columns_count === 1 ? __('lane') : __('lanes') }}
                                            &middot;
                                            {{ $wsBoard->cards_count }} {{ $wsBoard->cards_count === 1 ? __('card') : __('cards') }}
                                        </p>
                                    </div>
                                </a>
                            @empty
                                <p class="text-sm text-slate-500 dark:text-slate-400 col-span-2">{{ __('No boards in this workspace yet.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- Members -->
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            {{ __('Workspace Members') }}
                        </h4>

                        @if ($canManageActive)
                            <form wire:submit="addMember" class="flex flex-wrap items-start gap-2">
                                <div class="flex-1 min-w-[200px]">
                                    <x-text-input wire:model="memberEmail" type="email" placeholder="{{ __('Add member by email...') }}" class="w-full" />
                                    <x-input-error :messages="$errors->get('memberEmail')" class="mt-1" />
                                </div>
                                <div class="w-32">
                                    <x-select wire:model="memberRole">
                                        @foreach ($roles as $roleOption)
                                            <option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</option>
                                        @endforeach
                                    </x-select>
                                </div>
                                <x-primary-button>{{ __('Add Member') }}</x-primary-button>
                            </form>
                        @endif

                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            <div class="py-2.5 flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-900 dark:text-white">{{ $activeWorkspace->owner->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $activeWorkspace->owner->email }}</p>
                                </div>
                                <span class="rounded-full bg-indigo-50 dark:bg-indigo-950/70 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                                    {{ __('Owner') }}
                                </span>
                            </div>

                            @foreach ($activeWorkspace->users as $member)
                                @php
                                    $memberRoleEnum = \App\Enums\WorkspaceRole::tryFrom($member->pivot->role);
                                @endphp
                                <div class="py-2.5 flex items-center justify-between gap-3" wire:key="ws-member-{{ $member->id }}">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-slate-900 dark:text-white truncate">{{ $member->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $member->email }}</p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        @if ($canManageActive)
                                            <div class="w-28">
                                                <x-select wire:change="updateMemberRole({{ $member->id }}, $event.target.value)" class="py-1 text-xs">
                                                    @foreach ($roles as $roleOption)
                                                        <option value="{{ $roleOption->value }}" @selected($member->pivot->role === $roleOption->value)>
                                                            {{ $roleOption->label() }}
                                                        </option>
                                                    @endforeach
                                                </x-select>
                                            </div>
                                            <button type="button" wire:click="removeMember({{ $member->id }})" class="text-xs text-rose-500 hover:underline">
                                                {{ __('Remove') }}
                                            </button>
                                        @else
                                            <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                                                {{ $memberRoleEnum?->label() ?? ucfirst($member->pivot->role) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-12 text-center text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Create a workspace on the left to organize team boards together.') }}
                </div>
            @endif
        </div>
    </div>
</div>
