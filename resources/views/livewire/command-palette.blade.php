<div
    x-data
    @keydown.window.meta.k.prevent="$wire.openPalette()"
    @keydown.window.ctrl.k.prevent="$wire.openPalette()"
    @open-command-palette.window="$wire.openPalette()"
    @keydown.escape.window="if ($wire.open) $wire.closePalette()"
>
    @if ($open)
        <div class="fixed inset-0 z-50 flex items-start justify-center pt-16 sm:pt-24 px-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="closePalette"></div>

            <div class="relative z-10 w-full max-w-xl rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
                <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-200 dark:border-slate-800">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5 text-slate-400 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        type="text"
                        wire:model.live.debounce.200ms="query"
                        placeholder="{{ __('Search boards, cards, notes, comments...') }}"
                        dir="auto"
                        autofocus
                        x-init="$el.focus()"
                        class="w-full border-0 bg-transparent p-0 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                    />
                    @if ($canUseAi && trim($query) !== '')
                        <button type="button" wire:click="askAi" wire:loading.attr="disabled"
                            class="rounded-md bg-indigo-600 hover:bg-indigo-500 px-2.5 py-1 text-[11px] font-semibold text-white shrink-0 transition disabled:opacity-50">
                            <span wire:loading.remove wire:target="askAi">✨ {{ __('Ask AI') }}</span>
                            <span wire:loading wire:target="askAi">...</span>
                        </button>
                    @endif
                    <button type="button" wire:click="closePalette" class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                        Esc
                    </button>
                </div>

                <div class="max-h-96 overflow-y-auto kanban-scroll p-3 space-y-4">
                    @if (trim($query) === '')
                        <div class="space-y-1.5">
                            <p class="px-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Quick Actions') }}</p>
                            <button type="button" wire:click="closePalette"
                                onclick="Livewire.dispatch('openModal', { component: 'modals.create-board' })"
                                class="w-full flex items-center justify-between rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                <span>{{ __('Create new board') }}</span>
                                <span class="text-xs text-slate-400">{{ __('Modal') }}</span>
                            </button>
                            @if (auth()->user()?->hasPermission('ai.voice_architect'))
                                <button type="button" wire:click="closePalette"
                                    onclick="window.dispatchEvent(new CustomEvent('open-voice-architect'))"
                                    class="w-full flex items-center justify-between rounded-lg px-3 py-2 text-sm text-indigo-700 dark:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 transition">
                                    <span>🎙️ {{ __('Open Voice-to-Kanban Architect') }}</span>
                                    <span class="text-xs text-indigo-500">{{ __('AI') }}</span>
                                </button>
                            @endif
                            <a href="{{ route('workspaces.index') }}" wire:navigate wire:click="closePalette"
                                class="w-full flex items-center justify-between rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                <span>{{ __('Open Workspaces') }}</span>
                                <span class="text-xs text-slate-400">{{ __('Page') }}</span>
                            </a>
                            <a href="{{ route('users.index') }}" wire:navigate wire:click="closePalette"
                                class="w-full flex items-center justify-between rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                <span>{{ __('Manage Users & Roles') }}</span>
                                <span class="text-xs text-slate-400">{{ __('Page') }}</span>
                            </a>
                            <button type="button" onclick="window.toggleTheme && window.toggleTheme()"
                                class="w-full flex items-center justify-between rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                <span>{{ __('Toggle Dark / Light Mode') }}</span>
                                <span class="text-xs text-slate-400">{{ __('Theme') }}</span>
                            </button>
                        </div>
                    @else
                        @if ($aiError)
                            <div class="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/30 p-3 text-xs text-rose-700 dark:text-rose-300" dir="auto">
                                {{ $aiError }}
                            </div>
                        @endif

                        @if ($aiAnswer)
                            <div class="rounded-xl border border-indigo-200 dark:border-indigo-800/80 bg-indigo-50/70 dark:bg-indigo-950/30 p-3.5 space-y-2.5" dir="auto">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-indigo-700 dark:text-indigo-300">✨ {{ __('AI Answer') }}</span>
                                    <button type="button" wire:click="$set('aiAnswer', null)" class="text-xs text-slate-400 hover:text-slate-600">×</button>
                                </div>
                                <p class="text-sm text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line">{{ $aiAnswer }}</p>
                                @if ($aiMatchedCards->isNotEmpty())
                                    <div class="pt-2 border-t border-indigo-200/70 dark:border-indigo-800/60 space-y-1">
                                        <p class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">{{ __('Referenced Cards:') }}</p>
                                        @foreach ($aiMatchedCards as $mCard)
                                            <a href="{{ route('boards.show', $mCard->column->board) }}" wire:navigate wire:click="closePalette"
                                                class="block rounded-lg bg-white/80 dark:bg-slate-900/70 px-2.5 py-1.5 text-xs hover:bg-white dark:hover:bg-slate-900 transition">
                                                <span class="font-semibold text-slate-900 dark:text-white">{{ $mCard->title }}</span>
                                                <span class="text-slate-500 dark:text-slate-400 ms-1">({{ $mCard->column->board->title }} &rarr; {{ $mCard->column->title }})</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($boards->isNotEmpty())
                            <div class="space-y-1">
                                <p class="px-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Boards') }}</p>
                                @foreach ($boards as $board)
                                    <a href="{{ route('boards.show', $board) }}" wire:navigate wire:click="closePalette"
                                        class="flex items-center justify-between rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                        <span class="text-sm font-medium text-slate-900 dark:text-white" dir="auto">{{ $board->title }}</span>
                                        <span class="text-xs text-indigo-600 dark:text-indigo-400">{{ __('Open board') }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if ($cards->isNotEmpty())
                            <div class="space-y-1">
                                <p class="px-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Cards') }}</p>
                                @foreach ($cards as $card)
                                    <a href="{{ route('boards.show', $card->column->board) }}" wire:navigate wire:click="closePalette"
                                        class="block rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                        <p class="text-sm font-medium text-slate-900 dark:text-white" dir="auto">{{ $card->title }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400" dir="auto">
                                            {{ $card->column->board->title }} &rarr; {{ $card->column->title }}
                                        </p>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if ($comments->isNotEmpty())
                            <div class="space-y-1">
                                <p class="px-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Comments') }}</p>
                                @foreach ($comments as $comment)
                                    <a href="{{ route('boards.show', $comment->card->column->board) }}" wire:navigate wire:click="closePalette"
                                        class="block rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200" dir="auto">
                                            {{ $comment->card->title }} &middot; {{ $comment->user?->name }}
                                        </p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate" dir="auto">{{ $comment->body }}</p>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if (! $aiAnswer && ! $aiError && $boards->isEmpty() && $cards->isEmpty() && $comments->isEmpty())
                            <p class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                {{ __('No matching boards, cards, or comments found.') }}
                            </p>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
