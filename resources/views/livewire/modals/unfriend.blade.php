<x-modal-wrapper :title="__('Unfriend')">
    <div class="pb-6 text-sm text-slate-600 dark:text-slate-300">
        {!! __('Are you sure you want to unfriend :name?', ['name' => '<span class="font-semibold text-slate-900 dark:text-white">' . e($friend->name) . '</span>']) !!}
    </div>

    <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="$dispatch('closeModal')">{{ __('Cancel') }}</x-secondary-button>
        <x-danger-button type="button" wire:loading.attr="disabled" wire:click="unfriendUser">
            <span wire:loading.remove>{{ __('Unfriend') }}</span>
            <span wire:loading>{{ __('Unfriending...') }}</span>
        </x-danger-button>
    </div>
</x-modal-wrapper>
