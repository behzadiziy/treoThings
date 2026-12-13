<x-modal-wrapper :title="__('Leave Board')">
    <div class="pb-6 text-sm text-slate-600 dark:text-slate-300">
        {!! __('Are you sure you want to leave :board?', ['board' => '<span class="font-semibold text-slate-900 dark:text-white">' . e($board->title) . '</span>']) !!}
    </div>

    <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="$dispatch('closeModal')">{{ __('Cancel') }}</x-secondary-button>
        <x-danger-button type="button" wire:loading.attr="disabled" wire:click="leaveTheBoard">
            <span wire:loading.remove>{{ __('Leave Board') }}</span>
            <span wire:loading>{{ __('Leaving...') }}</span>
        </x-danger-button>
    </div>
</x-modal-wrapper>
