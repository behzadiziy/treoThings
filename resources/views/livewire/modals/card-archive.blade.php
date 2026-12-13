<x-modal-wrapper :title="__('Archived Cards')">
    <div class="max-h-96 overflow-y-auto kanban-scroll space-y-2">
        @forelse ($cards as $card)
            <div class="border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 flex items-center justify-between gap-3" wire:key="archived-card-{{ $card->id }}">
                <div class="min-w-0">
                    <div class="text-sm font-medium text-slate-900 dark:text-white truncate" dir="auto">{{ $card->title }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $card->column?->title ?? __('Unknown lane') }} &middot; {{ __('Archived :time', ['time' => $card->archived_at?->diffForHumans()]) }}
                    </div>
                </div>
                @if ($canEdit)
                    <div class="flex items-center gap-3 shrink-0">
                        <button type="button" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline"
                            wire:click="unarchiveCard({{ $card->id }})">
                            {{ __('Put back') }}
                        </button>
                        <button type="button" class="text-xs font-medium text-rose-600 dark:text-rose-400 hover:underline"
                            wire:click="deleteCardPermanently({{ $card->id }})">
                            {{ __('Delete') }}
                        </button>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-6">{{ __('No archived cards.') }}</p>
        @endforelse
    </div>
</x-modal-wrapper>
