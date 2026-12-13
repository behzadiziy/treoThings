<x-modal-wrapper :title="__('Reject Friend Request')">
    <div class="pb-6 text-sm text-slate-600 dark:text-slate-300">
        {!! __('Reject the friend request from :name?', ['name' => '<span class="font-semibold text-slate-900 dark:text-white">' . e($pendingRequestFrom->name) . '</span>']) !!}
    </div>

    <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="$dispatch('closeModal')">{{ __('Cancel') }}</x-secondary-button>
        <x-danger-button type="button" wire:loading.attr="disabled" wire:click="rejectRequest">
            <span wire:loading.remove>{{ __('Reject Request') }}</span>
            <span wire:loading>{{ __('Rejecting...') }}</span>
        </x-danger-button>
    </div>
</x-modal-wrapper>
