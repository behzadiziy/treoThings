<x-modal-wrapper :title="__('Add a New Friend')">
    <form wire:submit="sendRequest" class="space-y-4">
        @if (session('error'))
            <div class="flex items-center p-3 text-sm text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 rounded-lg" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="flex items-center p-3 text-sm text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 rounded-lg" role="alert">
                {{ session('warning') }}
            </div>
        @endif

        <div>
            <x-input-label for="friend-email" :value="__('User Email')" />
            <x-text-input id="friend-email" type="email" placeholder="colleague@example.com" class="w-full mt-1" autofocus
                wire:model="addNewFriendForm.email" />
            <x-input-error :messages="$errors->get('addNewFriendForm.email')" class="mt-1" />
        </div>

        <div class="flex justify-end gap-2">
            <x-secondary-button wire:click="$dispatch('closeModal')">{{ __('Cancel') }}</x-secondary-button>
            <x-primary-button wire:loading.attr="disabled">
                <span wire:loading.remove>{{ __('Send Request') }}</span>
                <span wire:loading>{{ __('Sending...') }}</span>
            </x-primary-button>
        </div>
    </form>
</x-modal-wrapper>
