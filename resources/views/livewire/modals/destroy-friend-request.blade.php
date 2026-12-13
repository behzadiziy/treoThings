<x-modal-wrapper :title="__('Cancel Friend Request')">
    <div class="pb-6 text-sm text-slate-600 dark:text-slate-300">
        {!! __('Cancel your friend request to :name?', ['name' => '<span class="font-semibold text-slate-900 dark:text-white">' . e($pendingRequestTo->name) . '</span>']) !!}
    </div>

    <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="$dispatch('closeModal')">{{ __('Keep') }}</x-secondary-button>
        <x-danger-button type="button" wire:loading.attr="disabled" wire:click="cancelRequest">
            <span wire:loading.remove>{{ __('Cancel Request') }}</span>
            <span wire:loading>{{ __('Canceling...') }}</span>
        </x-danger-button>
    </div>
</x-modal-wrapper>
