@props(['title'])

<div class="flex flex-col max-h-[86vh] text-start text-slate-900 dark:text-slate-100">
    <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-slate-200 dark:border-slate-700 shrink-0">
        <h2 class="font-semibold text-lg text-slate-900 dark:text-white truncate" dir="auto">{{ $title }}</h2>
        <button type="button" wire:click="$dispatch('closeModal')"
            aria-label="{{ __('Close') }}"
            class="shrink-0 rounded-lg p-1 text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                stroke="currentColor" class="size-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto kanban-scroll px-6 py-5">
        {{ $slot }}
    </div>
</div>
