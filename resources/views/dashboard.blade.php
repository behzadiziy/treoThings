<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 dark:text-white leading-tight">
                    {{ __('Workspace') }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Organize boards, track tasks, and collaborate with teammates.') }}
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @if (auth()->user()?->hasPermission('ai.voice_architect'))
                    <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('open-voice-architect'))"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 dark:border-indigo-800/80 bg-indigo-50/80 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/70 px-3 py-2 text-sm font-semibold text-indigo-700 dark:text-indigo-300 shadow-sm transition shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" />
                        </svg>
                        <span>{{ __('Voice AI') }}</span>
                    </button>
                @endif
                <button type="button"
                    onclick="Livewire.dispatch('openModal', { component: 'modals.create-board' })"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('New Board') }}</span>
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <livewire:board-index />
    </div>
</x-app-layout>
