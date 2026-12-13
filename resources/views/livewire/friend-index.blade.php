<div>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 dark:text-white leading-tight">
                    {{ __('Friends & Collaborators') }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Connect with teammates to share boards and collaborate.') }}
                </p>
            </div>
            <button type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition shrink-0"
                wire:click="$dispatch('openModal', { component: 'modals.add-new-friend' })">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                </svg>
                <span>{{ __('Add New Friend') }}</span>
            </button>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-6 gap-6">
        <div class="lg:col-span-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 overflow-hidden shadow-sm rounded-xl">
                <div class="p-6 space-y-4">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white">
                        {{ __('My Friends (:count)', ['count' => $friends->count()]) }}
                    </h3>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($friends as $friend)
                            <div class="py-3 flex items-center justify-between gap-3" wire:key="friend-{{ $friend->id }}">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="size-9 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-semibold text-sm flex items-center justify-center shrink-0">
                                        {{ mb_strtoupper(mb_substr($friend->name, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium text-sm text-slate-900 dark:text-white truncate" dir="auto">{{ $friend->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $friend->email }}</p>
                                    </div>
                                </div>
                                <button type="button"
                                    class="text-xs font-medium text-rose-600 dark:text-rose-400 hover:underline shrink-0"
                                    wire:click="$dispatch('openModal', { component: 'modals.unfriend', arguments: { friend: {{ $friend->id }} } })">
                                    {{ __('Unfriend') }}
                                </button>
                            </div>
                        @empty
                            <div class="text-slate-500 dark:text-slate-400 text-sm text-center border border-dashed border-slate-200 dark:border-slate-700 rounded-xl px-4 py-8">
                                <p>{{ __('No friends added yet. Invite someone using their email address!') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 overflow-hidden shadow-sm rounded-xl">
                <div class="p-6 space-y-6">
                    <div class="space-y-3">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white">
                            {{ __('Incoming Requests (:count)', ['count' => $pendingFriendsFrom->count()]) }}
                        </h3>
                        <div class="space-y-2.5">
                            @forelse ($pendingFriendsFrom as $pendingRequestFrom)
                                <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 dark:bg-slate-800/70 px-3 py-2" wire:key="req-from-{{ $pendingRequestFrom->id }}">
                                    <span class="text-sm font-medium text-slate-800 dark:text-slate-100 truncate" dir="auto">{{ $pendingRequestFrom->name }}</span>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button"
                                            class="rounded-md bg-indigo-600 hover:bg-indigo-500 px-2.5 py-1 text-xs font-semibold text-white transition"
                                            wire:click="acceptFriendRequest({{ $pendingRequestFrom->id }})">
                                            {{ __('Accept') }}
                                        </button>
                                        <button type="button"
                                            class="text-xs font-medium text-rose-600 dark:text-rose-400 hover:underline"
                                            wire:click="$dispatch('openModal', { component: 'modals.reject-friend-request', arguments: { pendingRequestFrom: {{ $pendingRequestFrom->id }} } })">
                                            {{ __('Reject') }}
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No incoming friend requests.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white">
                            {{ __('Sent Requests (:count)', ['count' => $pendingFriendsTo->count()]) }}
                        </h3>
                        <div class="space-y-2.5">
                            @forelse ($pendingFriendsTo as $pendingRequestTo)
                                <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 dark:bg-slate-800/70 px-3 py-2" wire:key="req-to-{{ $pendingRequestTo->id }}">
                                    <span class="text-sm font-medium text-slate-800 dark:text-slate-100 truncate" dir="auto">{{ $pendingRequestTo->name }}</span>
                                    <button type="button"
                                        class="text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition shrink-0"
                                        wire:click="$dispatch('openModal', { component: 'modals.destroy-friend-request', arguments: { pendingRequestTo: {{ $pendingRequestTo->id }} } })">
                                        {{ __('Cancel') }}
                                    </button>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No outgoing requests.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
