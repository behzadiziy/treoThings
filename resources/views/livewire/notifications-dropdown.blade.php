<div class="relative" x-data="{ open: false }" wire:poll.visible.15s @click.outside="open = false">
    <button type="button"
        @click="open = ! open"
        title="{{ __('Notifications') }}"
        aria-label="{{ __('Notifications') }}"
        class="relative inline-flex items-center justify-center rounded-lg p-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>

        @if ($unreadCount > 0)
            <span class="absolute -top-0.5 -end-0.5 inline-flex items-center justify-center min-w-[18px] h-[18px] rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-slate-900">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        style="display: none;"
        class="absolute end-0 z-50 mt-2 w-80 sm:w-96 rounded-xl bg-white dark:bg-slate-800 shadow-xl ring-1 ring-black/5 dark:ring-slate-700 overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 dark:border-slate-700">
            <span class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Notifications') }}</span>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead"
                    class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                    {{ __('Mark all read') }}
                </button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto kanban-scroll divide-y divide-slate-100 dark:divide-slate-700/70">
            @forelse ($notifications as $notification)
                <button type="button"
                    wire:click="openNotification('{{ $notification->id }}')"
                    @click="open = false"
                    class="w-full text-start px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition flex items-start gap-3 {{ $notification->read_at === null ? 'bg-indigo-50/40 dark:bg-indigo-950/20' : '' }}">
                    <span class="mt-1.5 size-2 rounded-full shrink-0 {{ $notification->read_at === null ? 'bg-indigo-600 dark:bg-indigo-400' : 'bg-transparent' }}"></span>
                    <div class="min-w-0 flex-1 space-y-0.5">
                        <p class="text-xs font-semibold text-slate-900 dark:text-white">
                            {{ __($notification->data['title'] ?? 'Notification') }}
                        </p>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-snug" dir="auto">
                            {{ $notification->data['message'] ?? '' }}
                        </p>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500">
                            {{ $notification->created_at->diffForHumans() }}
                        </p>
                    </div>
                </button>
            @empty
                <div class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    {{ __('You\'re all caught up!') }}
                </div>
            @endforelse
        </div>
    </div>
</div>
