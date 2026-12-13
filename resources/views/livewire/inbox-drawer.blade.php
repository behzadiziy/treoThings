<div
    x-data
    @toggle-inbox.window="if ($wire.open) { $wire.set('open', false) } else { $wire.openDrawer() }"
    @keydown.escape.window="if ($wire.open) $wire.set('open', false)"
>
    @if ($open)
        <div class="fixed inset-0 z-50 flex justify-end">
            <div class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]" wire:click="$set('open', false)"></div>

            <div class="relative z-10 w-full max-w-md bg-white dark:bg-slate-900 border-s border-slate-200 dark:border-slate-800 shadow-2xl flex flex-col h-full">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-800">
                    <div>
                        <h2 class="font-bold text-base text-slate-900 dark:text-white">{{ __('Personal Inbox') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Capture quick thoughts, then send them to any board.') }}</p>
                    </div>
                    <button type="button" wire:click="$set('open', false)" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-slate-800">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="addItem" class="p-4 border-b border-slate-200 dark:border-slate-800 space-y-2.5 bg-slate-50/60 dark:bg-slate-950/40">
                    <x-text-input wire:model="newTitle" placeholder="{{ __('Quick capture a task or idea...') }}" dir="auto" class="w-full" />
                    <x-input-error :messages="$errors->get('newTitle')" />
                    <x-textarea wire:model="newNotes" rows="2" placeholder="{{ __('Optional notes...') }}" dir="auto" class="w-full" />
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        @if ($canUseAi && $items->isNotEmpty() && $editableColumns->isNotEmpty())
                            <div class="flex items-center gap-1.5">
                                <button type="button" wire:click="aiTriageInbox" wire:loading.attr="disabled"
                                    class="rounded-lg border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/60 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition disabled:opacity-50">
                                    ✨ {{ __('AI Triage') }}
                                </button>
                                @if (! empty($aiSuggestions))
                                    <button type="button" wire:click="applyAllAiSuggestions"
                                        class="rounded-lg bg-emerald-600 hover:bg-emerald-500 px-2.5 py-1.5 text-xs font-semibold text-white transition">
                                        {{ __('Apply All') }}
                                    </button>
                                @endif
                            </div>
                        @else
                            <span></span>
                        @endif
                        <x-primary-button>{{ __('Add to Inbox') }}</x-primary-button>
                    </div>
                </form>

                <div class="flex-1 overflow-y-auto kanban-scroll p-4 space-y-3">
                    @forelse ($items as $item)
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-800/70 p-3.5 space-y-2.5" wire:key="inbox-{{ $item->id }}">
                            <div class="flex items-start justify-between gap-2">
                                <label class="flex items-start gap-2.5 flex-1 min-w-0 cursor-pointer">
                                    <input type="checkbox" wire:click="toggleDone({{ $item->id }})" @checked($item->is_done)
                                        class="mt-0.5 size-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium {{ $item->is_done ? 'line-through text-slate-400' : 'text-slate-900 dark:text-white' }}" dir="auto">
                                            {{ $item->title }}
                                        </p>
                                        @if ($item->notes)
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" dir="auto">{{ $item->notes }}</p>
                                        @endif
                                    </div>
                                </label>
                                <button type="button" wire:click="deleteItem({{ $item->id }})" class="text-xs text-rose-500 hover:underline shrink-0">
                                    {{ __('Delete') }}
                                </button>
                            </div>

                            @if (! empty($aiSuggestions[$item->id]))
                                <div class="rounded-lg border border-indigo-200 dark:border-indigo-800/70 bg-indigo-50/70 dark:bg-indigo-950/30 px-2.5 py-1.5 text-[11px] text-indigo-800 dark:text-indigo-200" dir="auto">
                                    <span class="font-semibold">✨ {{ $aiSuggestions[$item->id]['board_title'] }} &rarr; {{ $aiSuggestions[$item->id]['column_title'] }}</span>
                                    @if (! empty($aiSuggestions[$item->id]['priority']))
                                        <span class="ms-1 uppercase font-bold">({{ $aiSuggestions[$item->id]['priority'] }})</span>
                                    @endif
                                    @if (! empty($aiSuggestions[$item->id]['reason']))
                                        <p class="text-slate-600 dark:text-slate-300 mt-0.5">{{ $aiSuggestions[$item->id]['reason'] }}</p>
                                    @endif
                                </div>
                            @endif

                            @if ($editableColumns->isNotEmpty())
                                <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-700/70">
                                    <div class="flex-1">
                                        <x-select wire:model="selectedColumns.{{ $item->id }}" class="py-1 text-xs">
                                            <option value="">{{ __('Send to board list...') }}</option>
                                            @foreach ($editableColumns as $col)
                                                <option value="{{ $col->id }}">{{ $col->board->title }} &rarr; {{ $col->title }}</option>
                                            @endforeach
                                        </x-select>
                                    </div>
                                    <button type="button" wire:click="moveToBoard({{ $item->id }})"
                                        class="rounded-lg bg-indigo-600 hover:bg-indigo-500 px-2.5 py-1.5 text-xs font-semibold text-white shrink-0 transition">
                                        {{ __('Send') }}
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('selectedColumns.' . $item->id)" />
                            @endif
                        </div>
                    @empty
                        <p class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                            {{ __('Your inbox is empty. Capture tasks anytime!') }}
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
