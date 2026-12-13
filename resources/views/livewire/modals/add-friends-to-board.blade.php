<x-modal-wrapper :title="__('Share & Invite to Board')">
    @if (session()->has('message'))
        <div class="mb-4 p-3 text-sm text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 rounded-lg">
            {{ session('message') }}
        </div>
    @endif

    <div class="space-y-6">
        <!-- Add team user -->
        <form wire:submit.prevent="shareWithFriend" class="space-y-3">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ __('Add Team Member') }}
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label for="friendId" class="sr-only">{{ __('Select User') }}</label>
                    <x-select wire:model="friend_id" id="friendId">
                        <option value="">{{ __('Select User') }}</option>
                        @foreach ($friends as $friend)
                            <option value="{{ $friend->id }}">
                                {{ $friend->name }}@if ($friend->job_title) — {{ $friend->job_title }}@endif
                            </option>
                        @endforeach
                    </x-select>
                    @error('friend_id')
                        <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label for="permission" class="sr-only">{{ __('Permission Level') }}</label>
                    <x-select wire:model="permission" id="permission">
                        @foreach ($permissions as $permissionOption)
                            <option value="{{ $permissionOption }}">{{ __($permissionOption) }}</option>
                        @endforeach
                    </x-select>
                    @error('permission')
                        <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <x-primary-button>{{ __('Add Member To Board') }}</x-primary-button>
        </form>

        <!-- Invite via Link or Email -->
        <div class="pt-4 border-t border-slate-200 dark:border-slate-700 space-y-3">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ __('Invite via Link or Email (No Friendship Needed)') }}
            </h3>

            <form wire:submit.prevent="createInvite" class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <x-text-input wire:model="inviteEmail" type="email" placeholder="{{ __('Optional email (leave blank for open link)') }}" class="w-full" />
                        <x-input-error :messages="$errors->get('inviteEmail')" class="mt-1" />
                    </div>
                    <div>
                        <x-select wire:model="invitePermission">
                            @foreach ($permissions as $permissionOption)
                                <option value="{{ $permissionOption }}">{{ __($permissionOption) }}</option>
                            @endforeach
                        </x-select>
                    </div>
                </div>

                <x-secondary-button type="submit">{{ __('Generate Invite Link') }}</x-secondary-button>
            </form>

            @if ($invitations->isNotEmpty())
                <div class="space-y-2 max-h-40 overflow-y-auto kanban-scroll">
                    @foreach ($invitations as $invitation)
                        <div class="rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-2 flex items-center justify-between gap-2 text-xs" wire:key="invite-{{ $invitation->id }}">
                            <div class="min-w-0">
                                <div class="font-medium text-slate-800 dark:text-slate-100 truncate">
                                    {{ $invitation->email ?? __('Open shareable link') }}
                                    <span class="ms-1 rounded bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 text-[10px] font-semibold">
                                        {{ __($invitation->permission) }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-400 truncate" dir="ltr">{{ $invitation->inviteUrl() }}</div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0" x-data="{ copied: false }">
                                <button type="button"
                                    x-on:click="navigator.clipboard?.writeText(@js($invitation->inviteUrl())); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                    <span x-show="!copied">{{ __('Copy Link') }}</span>
                                    <span x-show="copied" x-cloak>{{ __('Copied!') }}</span>
                                </button>
                                <button type="button" wire:click="revokeInvite({{ $invitation->id }})"
                                    class="font-medium text-rose-600 dark:text-rose-400 hover:underline">
                                    {{ __('Revoke') }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Current Board Members -->
        <div class="pt-4 border-t border-slate-200 dark:border-slate-700">
            <div class="font-semibold text-sm text-slate-900 dark:text-white mb-3">
                {{ __('Board Members (:count)', ['count' => $collaborations->count()]) }}
            </div>
            <div class="max-h-52 overflow-y-auto kanban-scroll space-y-2">
                @forelse ($collaborations as $collaboration)
                    <div class="border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 flex items-center justify-between gap-3" wire:key="collab-{{ $collaboration->id }}">
                        <div class="text-sm font-medium text-slate-800 dark:text-slate-100 truncate" dir="auto">
                            {{ $collaboration->name }}
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <div class="w-24">
                                <x-select wire:model="collaborationPermissions.{{ $collaboration->id }}"
                                    wire:change="updatePermission({{ $collaboration->id }}, $event.target.value)">
                                    @foreach ($permissions as $permissionOption)
                                        <option value="{{ $permissionOption }}"
                                            {{ $collaboration->pivot->permission === $permissionOption ? 'selected' : '' }}>
                                            {{ __($permissionOption) }}
                                        </option>
                                    @endforeach
                                </x-select>
                            </div>
                            <button type="button" class="text-xs font-medium text-rose-600 dark:text-rose-400 hover:underline"
                                wire:click="deleteUserFromBoard({{ $collaboration->id }})">{{ __('Remove') }}</button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No collaborators added yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-modal-wrapper>
