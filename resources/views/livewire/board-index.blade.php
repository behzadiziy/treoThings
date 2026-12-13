<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
    <!-- Search Bar + Quick Workspaces Strip -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="relative w-full sm:max-w-sm">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"
                class="size-4 text-slate-400 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <x-text-input
                wire:model.live.debounce.250ms="search"
                placeholder="{{ __('Search boards...') }}"
                dir="auto"
                class="w-full ps-9"
            />
        </div>
        <div class="flex items-center gap-3">
            @if (trim($search) !== '')
                <button type="button" wire:click="$set('search', '')" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                    {{ __('Clear search') }}
                </button>
            @endif
            <a href="{{ route('workspaces.index') }}" wire:navigate
                class="inline-flex items-center gap-1 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition">
                <span>{{ __('Workspaces (:count)', ['count' => $workspaces->count()]) }}</span>
                <span class="rtl:rotate-180">&rarr;</span>
            </a>
        </div>
    </div>

    <!-- Starred Boards -->
    @if ($starredBoards->isNotEmpty())
        <section class="space-y-3">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4 text-amber-400">
                    <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                </svg>
                <span>{{ __('Starred Boards') }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                @foreach ($starredBoards as $board)
                    <div wire:key="starred-{{ $board->id }}"
                        class="group relative overflow-hidden rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm hover:shadow-md hover:border-indigo-300 dark:hover:border-indigo-700 transition">
                        <div class="h-2 {{ $board->themeEnum()->accentBarClasses() }}"></div>
                        <a href="{{ route('boards.show', $board) }}" wire:navigate class="block p-5 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-semibold text-base text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition truncate" dir="auto">
                                    {{ $board->title }}
                                </h3>
                                <button type="button" wire:click.prevent="toggleStar({{ $board->id }})" title="{{ __('Unstar board') }}"
                                    class="shrink-0 text-amber-400 hover:scale-110 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">
                                        <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                            @if ($board->description)
                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2" dir="auto">{{ $board->description }}</p>
                            @endif
                            <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                                <span>
                                    {{ $board->columns_count }} {{ $board->columns_count === 1 ? __('lane') : __('lanes') }}
                                    &middot;
                                    {{ $board->cards_count }} {{ $board->cards_count === 1 ? __('card') : __('cards') }}
                                </span>
                                @if ($board->workspace)
                                    <span class="truncate max-w-[100px]">{{ $board->workspace->name }}</span>
                                @endif
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- My Boards -->
    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ __('My Boards (:count)', ['count' => $ownedBoards->count()]) }}
            </h3>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            @foreach ($ownedBoards as $board)
                <div wire:key="owned-{{ $board->id }}"
                    class="group relative overflow-hidden rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm hover:shadow-md hover:border-indigo-300 dark:hover:border-indigo-700 transition flex flex-col">
                    <div class="h-2 {{ $board->themeEnum()->accentBarClasses() }}"></div>
                    <a href="{{ route('boards.show', $board) }}" wire:navigate class="flex-1 flex flex-col justify-between p-5 space-y-3">
                        <div class="space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <h4 class="font-semibold text-base text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition truncate" dir="auto">
                                    {{ $board->title }}
                                </h4>
                                <button type="button" wire:click.prevent="toggleStar({{ $board->id }})"
                                    title="{{ $board->is_starred ? __('Unstar board') : __('Star board') }}"
                                    class="shrink-0 {{ $board->is_starred ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600 hover:text-amber-400' }} transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">
                                        <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @if ($board->is_template)
                                    <span class="rounded bg-indigo-50 dark:bg-indigo-950/70 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300">{{ __('Template') }}</span>
                                @endif
                                @if ($board->workspace)
                                    <span class="rounded bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 text-[10px] font-medium text-slate-600 dark:text-slate-300">{{ $board->workspace->name }}</span>
                                @endif
                            </div>
                            @if ($board->description)
                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2" dir="auto">{{ $board->description }}</p>
                            @endif
                        </div>

                        <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                            <span>
                                {{ $board->columns_count }} {{ $board->columns_count === 1 ? __('lane') : __('lanes') }}
                                &middot;
                                {{ $board->cards_count }} {{ $board->cards_count === 1 ? __('card') : __('cards') }}
                            </span>
                            @if ($board->users->isNotEmpty())
                                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-medium">
                                    {{ __(':count members', ['count' => $board->users->count() + 1]) }}
                                </span>
                            @endif
                        </div>
                    </a>
                </div>
            @endforeach

            <button type="button"
                wire:click="$dispatch('openModal', { component: 'modals.create-board' })"
                class="min-h-[144px] rounded-xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/50 dark:bg-slate-900/40 hover:border-indigo-400 dark:hover:border-indigo-500 hover:bg-indigo-50/40 dark:hover:bg-indigo-950/20 flex flex-col items-center justify-center gap-2 p-6 text-slate-600 dark:text-slate-300 transition">
                <div class="size-9 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </div>
                <span class="text-sm font-semibold">{{ __('New Board / Template / Import') }}</span>
            </button>
        </div>
    </section>

    <!-- Workspace Boards -->
    @if ($workspaceBoards->isNotEmpty())
        <section class="space-y-3">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ __('Workspace Boards (:count)', ['count' => $workspaceBoards->count()]) }}
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                @foreach ($workspaceBoards as $board)
                    <div wire:key="ws-board-{{ $board->id }}"
                        class="group relative overflow-hidden rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm hover:shadow-md hover:border-indigo-300 dark:hover:border-indigo-700 transition">
                        <div class="h-2 {{ $board->themeEnum()->accentBarClasses() }}"></div>
                        <a href="{{ route('boards.show', $board) }}" wire:navigate class="flex flex-col justify-between p-5 space-y-3 h-full">
                            <div class="space-y-1.5">
                                <h4 class="font-semibold text-base text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition truncate" dir="auto">
                                    {{ $board->title }}
                                </h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $board->workspace?->name }} &middot; {{ $board->user?->name }}
                                </p>
                            </div>
                            <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                                {{ $board->columns_count }} {{ $board->columns_count === 1 ? __('lane') : __('lanes') }}
                                &middot;
                                {{ $board->cards_count }} {{ $board->cards_count === 1 ? __('card') : __('cards') }}
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Shared Boards -->
    @if ($sharedBoards->isNotEmpty())
        <section class="space-y-3">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ __('Shared With Me (:count)', ['count' => $sharedBoards->count()]) }}
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                @foreach ($sharedBoards as $board)
                    <div wire:key="shared-{{ $board->id }}"
                        class="group relative overflow-hidden rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm hover:shadow-md hover:border-indigo-300 dark:hover:border-indigo-700 transition">
                        <div class="h-2 {{ $board->themeEnum()->accentBarClasses() }}"></div>
                        <a href="{{ route('boards.show', $board) }}" wire:navigate class="flex flex-col justify-between p-5 space-y-3 h-full">
                            <div class="space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h4 class="font-semibold text-base text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition truncate" dir="auto">
                                        {{ $board->title }}
                                    </h4>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $board->pivot->permission === 'Edit' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                        {{ __($board->pivot->permission) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ __('Owner: :name', ['name' => $board->user?->name ?? __('Unknown')]) }}
                                </p>
                            </div>

                            <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                                <span>
                                    {{ $board->columns_count }} {{ $board->columns_count === 1 ? __('lane') : __('lanes') }}
                                    &middot;
                                    {{ $board->cards_count }} {{ $board->cards_count === 1 ? __('card') : __('cards') }}
                                </span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
