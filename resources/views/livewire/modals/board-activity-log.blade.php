<x-modal-wrapper :title="__('Board Activity Log')">
    <div class="max-h-96 overflow-y-auto kanban-scroll divide-y divide-slate-100 dark:divide-slate-800">
        @forelse ($activities as $activity)
            <div class="py-3 flex items-start gap-3" wire:key="board-activity-{{ $activity->id }}">
                <span class="size-7 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 text-xs font-semibold flex items-center justify-center shrink-0">
                    {{ mb_strtoupper(mb_substr($activity->user?->name ?? 'S', 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1 space-y-0.5">
                    <p class="text-sm text-slate-800 dark:text-slate-100" dir="auto">
                        {{ $activity->description }}
                    </p>
                    <p class="text-xs text-slate-400 dark:text-slate-500">
                        {{ $activity->created_at->diffForHumans() }}
                    </p>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-8">
                {{ __('No activity recorded on this board yet.') }}
            </p>
        @endforelse
    </div>
</x-modal-wrapper>
