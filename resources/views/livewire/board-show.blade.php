<div
    x-data="{
        showSidebar: false,
        hoveredCardId: null,
        showShortcuts: false,
        handleKey(event) {
            const tag = document.activeElement?.tagName;
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || document.activeElement?.isContentEditable) {
                return;
            }
            if (event.metaKey || event.ctrlKey || event.altKey) {
                return;
            }
            if (document.querySelector('[role=dialog]')) {
                return;
            }
            if (event.key === '/') {
                event.preventDefault();
                this.$refs.boardSearch?.focus();
            } else if (event.key.toLowerCase() === 'b') {
                event.preventDefault();
                this.showSidebar = !this.showSidebar;
            } else if (event.key === '?') {
                event.preventDefault();
                this.showShortcuts = !this.showShortcuts;
            } else if (event.key === 'Escape') {
                this.showShortcuts = false;
            } else if (this.hoveredCardId && @js($canEdit)) {
                if (event.code === 'Space') {
                    event.preventDefault();
                    $wire.toggleSelfAssign(this.hoveredCardId);
                } else if (event.key.toLowerCase() === 'c') {
                    event.preventDefault();
                    $wire.quickArchiveCard(this.hoveredCardId);
                } else if (event.key.toLowerCase() === 'e') {
                    event.preventDefault();
                    $wire.toggleCardDone(this.hoveredCardId);
                }
            }
            if (this.hoveredCardId && event.key.toLowerCase() === 's') {
                event.preventDefault();
                $wire.toggleWatchCard(this.hoveredCardId);
            }
        }
    }"
    x-on:keydown.window="handleKey($event)"
    class="{{ $board->themeEnum()->canvasClasses() }} min-h-[calc(100vh-65px)] flex flex-col w-full max-w-full min-w-0"
    wire:poll.visible.5s="checkForRemoteUpdates"
>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <a href="{{ route('dashboard') }}" wire:navigate title="{{ __('Back to Dashboard') }}"
                    class="rounded-lg p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-white dark:hover:bg-slate-800 transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5 rtl:rotate-180">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                </a>

                <button type="button"
                    x-on:click="showSidebar = !showSidebar"
                    title="{{ __('Toggle Board Switcher (b)') }}"
                    class="rounded-lg p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-white dark:hover:bg-slate-800 transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                    </svg>
                </button>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-bold text-xl text-slate-900 dark:text-white leading-tight truncate" dir="auto">
                            {{ $board->title }}
                        </h2>

                        @if ($isOwner)
                            <button type="button" wire:click="toggleStar"
                                title="{{ $board->is_starred ? __('Unstar board') : __('Star board') }}"
                                class="{{ $board->is_starred ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600 hover:text-amber-400' }} transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-5">
                                    <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        @endif

                        @if ($board->workspace)
                            <span class="hidden md:inline-flex items-center rounded-full bg-indigo-50 dark:bg-indigo-950/60 px-2 py-0.5 text-[11px] font-medium text-indigo-700 dark:text-indigo-300 ring-1 ring-indigo-200 dark:ring-indigo-800/70" dir="auto">
                                {{ $board->workspace->name }}
                            </span>
                        @endif

                        @if ($board->visibility !== 'private')
                            <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:text-slate-300">
                                {{ $board->visibility === 'public' ? __('Public') : __('Workspace') }}
                            </span>
                        @endif

                        @if (! $canEdit)
                            <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-xs font-medium text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-slate-700">
                                {{ __('View only') }}
                            </span>
                        @endif

                        <span class="hidden sm:inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-300 ring-1 ring-emerald-200 dark:ring-emerald-800/70" title="{{ __('Live sync active') }}">
                            <span class="size-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            {{ __('Live') }}
                        </span>
                    </div>

                    @if ($board->description)
                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5" dir="auto">
                            {{ $board->description }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- View Switcher -->
                <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 border border-slate-200 dark:border-slate-700">
                    @foreach ([
                        'board' => __('Board'),
                        'table' => __('Table'),
                        'calendar' => __('Calendar'),
                        'analytics' => __('Analytics'),
                    ] as $modeKey => $modeLabel)
                        <button type="button" wire:click="setViewMode('{{ $modeKey }}')"
                            class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $viewMode === $modeKey ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-indigo-300 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                            {{ $modeLabel }}
                        </button>
                    @endforeach
                </div>

                @if ($board->users->isNotEmpty())
                    <div class="hidden sm:flex items-center -space-x-2 rtl:space-x-reverse" title="{{ __('Board members') }}">
                        <span class="inline-flex size-7 items-center justify-center rounded-full bg-indigo-600 text-xs font-semibold text-white ring-2 ring-white dark:ring-slate-900"
                            title="{{ $board->user?->name }} ({{ __('Owner') }})">
                            {{ mb_strtoupper(mb_substr($board->user?->name ?? 'O', 0, 1)) }}
                        </span>
                        @foreach ($board->users->take(4) as $member)
                            <span class="inline-flex size-7 items-center justify-center rounded-full bg-slate-600 text-xs font-semibold text-white ring-2 ring-white dark:ring-slate-900"
                                title="{{ $member->name }} ({{ __($member->pivot->permission) }})">
                                {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                            </span>
                        @endforeach
                        @if ($board->users->count() > 4)
                            <span class="inline-flex size-7 items-center justify-center rounded-full bg-slate-200 dark:bg-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-200 ring-2 ring-white dark:ring-slate-900">
                                +{{ $board->users->count() - 4 }}
                            </span>
                        @endif
                    </div>
                @endif

                @if ($canUseVoiceArchitect)
                    <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('open-voice-architect', { detail: { boardId: {{ $board->id }} } }))"
                        title="{{ __('Add tasks to this board via Voice AI') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 dark:border-indigo-800/80 bg-indigo-50/90 dark:bg-indigo-950/60 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/70 shadow-sm transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" />
                        </svg>
                        <span class="hidden md:inline">{{ __('Voice AI') }}</span>
                    </button>
                @endif

                <button type="button" x-on:click="showShortcuts = true" title="{{ __('Keyboard shortcuts (?)') }}"
                    class="hidden sm:inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-500 hover:text-slate-800 dark:text-slate-300 dark:hover:text-white transition">
                    ?
                </button>

                <x-dropdown width="56">
                    <x-slot name="trigger">
                        <button type="button"
                            class="inline-flex shrink-0 whitespace-nowrap items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 shadow-sm transition">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM12.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM18.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                            </svg>
                            <span class="hidden sm:inline">{{ __('Board Menu') }}</span>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        @if ($isOwner)
                            <x-dropdown-button class="flex items-center gap-2"
                                x-on:click="Livewire.dispatch('openModal', { component: 'modals.board-settings', arguments: { board: {{ $board->id }} } })">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <span>{{ __('Board Settings & Power-Ups') }}</span>
                            </x-dropdown-button>

                            <x-dropdown-button class="flex items-center gap-2"
                                x-on:click="Livewire.dispatch('openModal', { component: 'modals.add-friends-to-board', arguments: { board: {{ $board->id }} } })">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                                </svg>
                                <span>{{ __('Share Board') }}</span>
                            </x-dropdown-button>
                        @endif

                        <x-dropdown-button class="flex items-center gap-2"
                            x-on:click="Livewire.dispatch('openModal', { component: 'modals.board-activity-log', arguments: { board: {{ $board->id }} } })">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <span>{{ __('Activity Log') }}</span>
                        </x-dropdown-button>

                        <x-dropdown-button class="flex items-center gap-2"
                            x-on:click="Livewire.dispatch('openModal', { component: 'modals.card-archive', arguments: { board: {{ $board->id }} } })">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                            </svg>
                            <span>{{ __('Archived Cards') }}</span>
                        </x-dropdown-button>

                        <x-dropdown-button class="flex items-center gap-2"
                            x-on:click="Livewire.dispatch('openModal', { component: 'modals.column-archive', arguments: { board: {{ $board->id }} } })">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                            </svg>
                            <span>{{ __('Archived Columns') }}</span>
                        </x-dropdown-button>

                        <a href="{{ route('boards.export.json', $board) }}"
                            class="block w-full px-4 py-2 text-start text-sm leading-5 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                            {{ __('Export JSON') }}
                        </a>

                        <a href="{{ route('boards.export.csv', $board) }}"
                            class="block w-full px-4 py-2 text-start text-sm leading-5 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                            {{ __('Export CSV') }}
                        </a>

                        @if (! $isOwner)
                            <x-dropdown-button class="flex items-center gap-2 text-rose-600 dark:text-rose-400"
                                x-on:click="Livewire.dispatch('openModal', { component: 'modals.left-from-board', arguments: { board: {{ $board->id }} } })">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15m-3 0-3-3m0 0 3-3m-3 3H15" />
                                </svg>
                                <span>{{ __('Leave Board') }}</span>
                            </x-dropdown-button>
                        @endif
                    </x-slot>
                </x-dropdown>
            </div>
        </div>
    </x-slot>

    <!-- Main Body with Collapsible Board Switcher Sidebar -->
    <div class="flex-1 flex min-h-0 min-w-0 max-w-full">
        <!-- Collapsible Board Switcher Sidebar -->
        <aside x-show="showSidebar" x-cloak
            class="w-64 shrink-0 border-e border-slate-200/80 dark:border-slate-800 bg-white/95 dark:bg-slate-900/95 backdrop-blur flex flex-col justify-between p-3 space-y-4">
            <div class="space-y-3 overflow-y-auto kanban-scroll">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Your Boards') }}</h3>
                    <button type="button" x-on:click="showSidebar = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs">
                        &times;
                    </button>
                </div>

                <div class="space-y-1">
                    @foreach ($switcherBoards as $swBoard)
                        <a href="{{ route('boards.show', $swBoard) }}" wire:navigate
                            class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-medium transition {{ $swBoard->id === $board->id ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="size-2.5 rounded-full shrink-0 {{ $swBoard->themeEnum()->swatchClasses() }}"></span>
                                <span class="truncate" dir="auto">{{ $swBoard->title }}</span>
                            </div>
                            @if ($swBoard->is_starred)
                                <span class="text-amber-400 text-[11px] shrink-0">&#9733;</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-1">
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('toggle-inbox'))"
                    class="w-full text-start rounded-lg px-2.5 py-2 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    {{ __('Personal Inbox') }}
                </button>
                <a href="{{ route('workspaces.index') }}" wire:navigate
                    class="block rounded-lg px-2.5 py-2 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    {{ __('Manage Workspaces') }}
                </a>
            </div>
        </aside>

        <!-- Primary View Content -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Filter & Search Toolbar (Shared across Board / Table / Calendar) -->
            @if ($viewMode !== 'analytics')
                <div class="px-4 sm:px-6 pt-4">
                    <div class="rounded-xl bg-white/80 dark:bg-slate-900/80 backdrop-blur border border-slate-200/80 dark:border-slate-800 px-3.5 py-2.5 flex flex-wrap items-center gap-2.5 shadow-sm">
                        <div class="relative flex-1 min-w-[180px] max-w-xs">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"
                                class="size-4 text-slate-400 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <x-text-input
                                x-ref="boardSearch"
                                wire:model.live.debounce.250ms="search"
                                placeholder="{{ __('Filter cards... (press /)') }}"
                                dir="auto"
                                class="w-full ps-9 py-1.5 text-xs"
                            />
                        </div>

                        <div class="w-28">
                            <x-select wire:model.live="filterStatus" class="py-1.5 text-xs">
                                <option value="all">{{ __('All Status') }}</option>
                                <option value="open">{{ __('Open') }}</option>
                                <option value="done">{{ __('Done') }}</option>
                            </x-select>
                        </div>

                        <div class="w-32">
                            <x-select wire:model.live="filterPriority" class="py-1.5 text-xs">
                                <option value="">{{ __('All Priorities') }}</option>
                                @foreach ($priorities as $priorityOption)
                                    <option value="{{ $priorityOption->value }}">{{ $priorityOption->label() }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        @if ($boardLabels->isNotEmpty())
                            <div class="w-36">
                                <x-select wire:model.live="filterLabelId" class="py-1.5 text-xs">
                                    <option value="">{{ __('All Labels') }}</option>
                                    @foreach ($boardLabels as $boardLabel)
                                        <option value="{{ $boardLabel->id }}">{{ $boardLabel->name }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                        @endif

                        <div class="w-32">
                            <x-select wire:model.live="filterDue" class="py-1.5 text-xs">
                                <option value="">{{ __('Any Due Date') }}</option>
                                <option value="overdue">{{ __('Overdue') }}</option>
                                <option value="today">{{ __('Due Today') }}</option>
                                <option value="upcoming">{{ __('Upcoming') }}</option>
                                <option value="none">{{ __('No Due Date') }}</option>
                            </x-select>
                        </div>

                        <div class="w-36">
                            <x-select wire:model.live="filterAssigneeId" class="py-1.5 text-xs">
                                <option value="">{{ __('All Assignees') }}</option>
                                <option value="me">{{ __('Assigned to me') }}</option>
                                <option value="unassigned">{{ __('Unassigned') }}</option>
                                @foreach ($boardMembers as $memberOption)
                                    <option value="{{ $memberOption->id }}">{{ $memberOption->name }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        @if ($hasActiveFilters)
                            <button type="button" wire:click="clearFilters"
                                class="inline-flex items-center gap-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-2.5 py-1.5 text-xs font-medium text-slate-700 dark:text-slate-200 transition">
                                {{ __('Clear filters') }}
                            </button>
                            @if ($viewMode === 'board')
                                <span class="text-[11px] text-amber-600 dark:text-amber-400 ms-auto">
                                    {{ __('Reordering paused while filters are active') }}
                                </span>
                            @endif
                        @endif
                    </div>
                </div>
            @endif

            @if ($viewMode === 'board')
                @php
                    $isSortable = $canEdit && ! $hasActiveFilters;
                @endphp
                <div class="flex-1 w-full p-4 sm:p-6 overflow-x-auto kanban-scroll">
                    <div
                        wire:key="board-lanes-{{ $isSortable ? 'sortable' : 'static' }}"
                        class="flex w-max gap-5 h-[calc(100vh-225px)] min-h-[420px]"
                        @if ($isSortable)
                            wire:sortable="sorted"
                            wire:sortable-group="moved"
                            wire:sortable.options="{ ghostClass: 'opacity-40' }"
                        @endif
                    >
                        @foreach ($columns as $column)
                            @php
                                $cards = $filteredCardsByColumn[$column->id] ?? collect();
                                $metrics = $columnMetrics[$column->id] ?? ['total' => 0, 'done' => 0];
                                $colColor = $column->colorEnum();
                                $overWip = $column->isOverWipLimit($metrics['total']);
                                $isWatchingCol = $column->watchers->contains('id', auth()->id());
                            @endphp

                            @if ($column->is_collapsed)
                                <div
                                    wire:key="column-{{ $column->id }}"
                                    @if ($isSortable) wire:sortable.item="{{ $column->id }}" @endif
                                    class="w-[54px] bg-slate-50/95 dark:bg-slate-900/95 border {{ $overWip ? 'border-rose-400 dark:border-rose-700' : 'border-slate-200/80 dark:border-slate-800' }} self-start shrink-0 rounded-xl shadow-sm py-3 px-2 flex flex-col items-center gap-3"
                                >
                                    @if ($colColor)
                                        <span class="size-2.5 rounded-full {{ $colColor->swatchClasses() }}"></span>
                                    @endif

                                    <button type="button" wire:click="toggleCollapseColumn({{ $column->id }})"
                                        title="{{ __('Expand :name', ['name' => $column->title]) }}"
                                        class="rounded-md p-1 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition">
                                        &raquo;
                                    </button>

                                    <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold {{ $overWip ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : 'bg-slate-200/80 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                        {{ $metrics['total'] }}
                                    </span>

                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-200 tracking-wide [writing-mode:vertical-rl] rotate-180 max-h-56 truncate" dir="auto">
                                        {{ $column->title }}
                                    </span>
                                </div>
                            @else
                                <div
                                    wire:key="column-{{ $column->id }}"
                                    @if ($isSortable) wire:sortable.item="{{ $column->id }}" @endif
                                    class="w-[295px] bg-slate-50/95 dark:bg-slate-900/95 border {{ $overWip ? 'border-rose-400 dark:border-rose-700' : 'border-slate-200/80 dark:border-slate-800' }} self-start shrink-0 rounded-xl shadow-sm max-h-full flex flex-col"
                                >
                                    @if ($colColor)
                                        <div class="h-1.5 w-full rounded-t-xl {{ $colColor->swatchClasses() }}"></div>
                                    @endif

                                    <!-- Column Header -->
                                    <div class="flex items-center justify-between gap-2 px-3.5 py-3 border-b border-slate-200/70 dark:border-slate-800">
                                        <div
                                            x-data="{ editing: false }"
                                            x-on:click.outside="editing = false"
                                            x-on:update-column.window="if ($event.detail?.columnId === {{ $column->id }}) editing = false"
                                            class="flex items-center gap-1.5 flex-1 min-w-0"
                                        >
                                            @if ($isSortable)
                                                <span wire:sortable.handle title="{{ __('Drag column') }}" class="cursor-grab active:cursor-grabbing text-slate-300 dark:text-slate-600 hover:text-slate-500 dark:hover:text-slate-400 shrink-0">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9h16.5m-16.5 6.75h16.5" />
                                                    </svg>
                                                </span>
                                            @endif

                                            @if ($canEdit)
                                                <button type="button"
                                                    class="text-start font-semibold text-sm text-slate-800 dark:text-slate-100 truncate flex-1 hover:text-indigo-600 dark:hover:text-indigo-400 transition"
                                                    dir="auto"
                                                    x-on:click="editing = true"
                                                    x-show="!editing"
                                                >
                                                    {{ $column->title }}
                                                </button>

                                                <template x-if="editing">
                                                    <form class="flex-1" wire:submit="updateColumn({{ $column->id }})">
                                                        <x-text-input
                                                            class="h-7 px-2 py-0.5 w-full text-sm"
                                                            dir="auto"
                                                            wire:model="columnTitles.{{ $column->id }}"
                                                            x-init="$el.focus(); $el.select()"
                                                            x-on:keydown.escape="editing = false"
                                                        />
                                                    </form>
                                                </template>
                                            @else
                                                <span class="font-semibold text-sm text-slate-800 dark:text-slate-100 truncate flex-1" dir="auto">
                                                    {{ $column->title }}
                                                </span>
                                            @endif

                                            <span
                                                title="{{ $column->wip_limit ? __('WIP Limit: :limit', ['limit' => $column->wip_limit]) : __('Done / Total') }}"
                                                class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $overWip ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : 'bg-slate-200/80 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                                @if ($column->wip_limit)
                                                    {{ $metrics['total'] }}/{{ $column->wip_limit }}
                                                @else
                                                    {{ $metrics['done'] }}/{{ $metrics['total'] }}
                                                @endif
                                            </span>
                                        </div>

                                        <div class="flex items-center gap-0.5 shrink-0">
                                            @if ($canEdit)
                                                <button type="button" wire:click="toggleCollapseColumn({{ $column->id }})"
                                                    title="{{ __('Collapse list') }}"
                                                    class="rounded-md p-1 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition text-xs font-bold">
                                                    &laquo;
                                                </button>
                                            @endif

                                            <x-dropdown width="56" :fixed="true">
                                                <x-slot name="trigger">
                                                    <button type="button" class="rounded-md p-1 text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM12.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM18.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                                                        </svg>
                                                    </button>
                                                </x-slot>
                                                <x-slot name="content">
                                                    <x-dropdown-button wire:click="toggleWatchColumn({{ $column->id }})">
                                                        {{ $isWatchingCol ? __('Unwatch list') : __('Watch list') }}
                                                    </x-dropdown-button>

                                                    @if ($canEdit)
                                                        <div class="border-t border-slate-100 dark:border-slate-700 my-1"></div>
                                                        <div class="px-4 py-1 text-[10px] font-bold uppercase text-slate-400">{{ __('Sort cards by') }}</div>
                                                        <x-dropdown-button wire:click="sortColumnCards({{ $column->id }}, 'due_date')">{{ __('Due Date') }}</x-dropdown-button>
                                                        <x-dropdown-button wire:click="sortColumnCards({{ $column->id }}, 'priority')">{{ __('Priority') }}</x-dropdown-button>
                                                        <x-dropdown-button wire:click="sortColumnCards({{ $column->id }}, 'title')">{{ __('Title (A-Z)') }}</x-dropdown-button>
                                                        <x-dropdown-button wire:click="sortColumnCards({{ $column->id }}, 'newest')">{{ __('Newest First') }}</x-dropdown-button>

                                                        <div class="border-t border-slate-100 dark:border-slate-700 my-1"></div>
                                                        <div class="px-4 py-1.5 space-y-1.5" x-on:click.stop>
                                                            <div class="text-[10px] font-bold uppercase text-slate-400">{{ __('List Accent Color') }}</div>
                                                            <div class="flex flex-wrap gap-1.5">
                                                                <button type="button" wire:click="updateColumnMeta({{ $column->id }}, null, {{ $column->wip_limit ?? 'null' }})"
                                                                    class="size-4 rounded-full border border-slate-300 dark:border-slate-600 text-[9px] flex items-center justify-center" title="{{ __('None') }}">&times;</button>
                                                                @foreach ($labelColors as $lc)
                                                                    <button type="button"
                                                                        title="{{ $lc->label() }}"
                                                                        wire:click="updateColumnMeta({{ $column->id }}, '{{ $lc->value }}', {{ $column->wip_limit ?? 'null' }})"
                                                                        class="size-4 rounded-full {{ $lc->swatchClasses() }} {{ $column->color === $lc->value ? 'ring-2 ring-indigo-500 ring-offset-1' : '' }}"></button>
                                                                @endforeach
                                                            </div>
                                                        </div>

                                                        <div class="px-4 py-1.5 flex items-center gap-1.5" x-on:click.stop x-data="{ wip: '{{ $column->wip_limit ?? '' }}' }">
                                                            <input type="number" min="0" x-model="wip" placeholder="{{ __('WIP') }}"
                                                                class="w-16 rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1 text-xs" />
                                                            <button type="button"
                                                                x-on:click="$wire.updateColumnMeta({{ $column->id }}, @js($column->color), wip || null)"
                                                                class="rounded bg-indigo-600 px-2 py-1 text-[11px] font-semibold text-white">
                                                                {{ __('Set WIP') }}
                                                            </button>
                                                        </div>

                                                        <div class="border-t border-slate-100 dark:border-slate-700 my-1"></div>
                                                        <x-dropdown-button wire:click="copyColumn({{ $column->id }})">{{ __('Duplicate list') }}</x-dropdown-button>

                                                        @if ($columns->count() > 1)
                                                            <div class="px-4 py-1 text-[10px] font-bold uppercase text-slate-400">{{ __('Move all cards to') }}</div>
                                                            @foreach ($columns->where('id', '!=', $column->id) as $targetCol)
                                                                <x-dropdown-button wire:click="moveAllColumnCards({{ $column->id }}, {{ $targetCol->id }})">
                                                                    &rarr; {{ $targetCol->title }}
                                                                </x-dropdown-button>
                                                            @endforeach
                                                        @endif

                                                        <div class="border-t border-slate-100 dark:border-slate-700 my-1"></div>
                                                        <x-dropdown-button wire:click="archiveAllColumnCards({{ $column->id }})" class="text-amber-600 dark:text-amber-400">
                                                            {{ __('Archive all cards') }}
                                                        </x-dropdown-button>
                                                        <x-dropdown-button wire:click="archiveColumn({{ $column->id }})" class="text-rose-600 dark:text-rose-400">
                                                            {{ __('Archive list') }}
                                                        </x-dropdown-button>
                                                    @endif
                                                </x-slot>
                                            </x-dropdown>
                                        </div>
                                    </div>

                                    @if ($overWip)
                                        <div class="px-3.5 py-1 bg-rose-50 dark:bg-rose-950/50 text-[11px] font-medium text-rose-700 dark:text-rose-300 border-b border-rose-200 dark:border-rose-900/60">
                                            {{ __('WIP limit exceeded (:count / :limit)', ['count' => $metrics['total'], 'limit' => $column->wip_limit]) }}
                                        </div>
                                    @endif

                                    <!-- Column Cards -->
                                    <div
                                        class="p-2.5 space-y-2 overflow-y-auto kanban-scroll min-h-[24px]"
                                        @if ($isSortable)
                                            wire:sortable-group.item-group="{{ $column->id }}"
                                            wire:sortable-group.options="{ filter: 'input, button, a, label', preventOnFilter: false, ghostClass: 'opacity-40' }"
                                        @endif
                                    >
                                        @forelse ($cards as $card)
                                            <div
                                                wire:key="card-{{ $card->id }}"
                                                @if ($isSortable) wire:sortable-group.item="{{ $card->id }}" @endif
                                            >
                                                <x-kanban-card :card="$card" :canEdit="$canEdit" />
                                            </div>
                                        @empty
                                            @if ($hasActiveFilters && $metrics['total'] > 0)
                                                <p class="text-center text-xs text-slate-400 dark:text-slate-500 py-3">{{ __('No matching cards') }}</p>
                                            @endif
                                        @endforelse
                                    </div>

                                    <!-- Add Card Footer -->
                                    @if ($canEdit)
                                        <div
                                            class="p-2.5 pt-1 border-t border-slate-200/50 dark:border-slate-800/70"
                                            x-data="{ adding: false, showTpl: false }"
                                            x-on:card-created.window="if ($event.detail?.columnId === {{ $column->id }}) { adding = false; showTpl = false; }"
                                        >
                                            <template x-if="adding">
                                                <form wire:submit="createCard({{ $column->id }})" class="space-y-2">
                                                    <div>
                                                        <x-input-label for="card-title-{{ $column->id }}" :value="__('Title')" class="sr-only" />
                                                        <x-text-input
                                                            id="card-title-{{ $column->id }}"
                                                            placeholder="{{ __('Enter card title...') }}"
                                                            dir="auto"
                                                            class="w-full"
                                                            wire:model="newCardTitles.{{ $column->id }}"
                                                            x-init="$el.focus()"
                                                            x-on:keydown.escape="adding = false"
                                                        />
                                                        <x-input-error :messages="$errors->get('newCardTitles.' . $column->id)" class="mt-1" />
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <x-primary-button>{{ __('Add Card') }}</x-primary-button>
                                                        <button type="button" class="text-xs font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200" x-on:click="adding = false">
                                                            {{ __('Cancel') }}
                                                        </button>
                                                    </div>
                                                </form>
                                            </template>

                                            <div x-show="!adding" class="flex items-center gap-1">
                                                <button type="button" x-on:click="adding = true"
                                                    class="flex-1 rounded-lg px-2.5 py-2 flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-800 transition">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                                    </svg>
                                                    <span>{{ __('Add a card') }}</span>
                                                </button>

                                                @if ($templateCards->isNotEmpty())
                                                    <button type="button" x-on:click="showTpl = !showTpl" title="{{ __('Create from card template') }}"
                                                        class="rounded-lg p-2 text-violet-600 dark:text-violet-400 hover:bg-violet-50 dark:hover:bg-violet-950/50 transition text-xs font-semibold">
                                                        {{ __('+ Tpl') }}
                                                    </button>
                                                @endif
                                            </div>

                                            @if ($templateCards->isNotEmpty())
                                                <div x-show="showTpl" x-cloak class="mt-2 rounded-lg border border-violet-200 dark:border-violet-800 bg-white dark:bg-slate-900 p-2 space-y-1">
                                                    <p class="text-[10px] font-bold uppercase text-violet-600 dark:text-violet-400 px-1">{{ __('Use Template') }}</p>
                                                    @foreach ($templateCards as $tpl)
                                                        <button type="button" wire:click="createCardFromTemplate({{ $column->id }}, {{ $tpl->id }})"
                                                            class="w-full text-start rounded px-2 py-1 text-xs text-slate-700 dark:text-slate-200 hover:bg-violet-50 dark:hover:bg-violet-950/60 truncate" dir="auto">
                                                            {{ $tpl->title }}
                                                        </button>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endforeach

                        <!-- Add Column -->
                        @if ($canEdit)
                            <div class="self-start shrink-0" x-data="{ adding: false }" x-on:column-create.window="adding = false">
                                <template x-if="adding">
                                    <form wire:submit="createColumn"
                                        class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm px-4 py-3 rounded-xl w-[280px] space-y-2.5">
                                        <div>
                                            <x-input-label for="new-column-title" :value="__('Title')" class="sr-only" />
                                            <x-text-input id="new-column-title" placeholder="{{ __('Column title...') }}" dir="auto" class="w-full"
                                                wire:model="createColumnForm.title" x-init="$el.focus()" x-on:keydown.escape="adding = false" />
                                            <x-input-error :messages="$errors->get('createColumnForm.title')" class="mt-1" />
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <x-primary-button>{{ __('Create') }}</x-primary-button>
                                            <button type="button" class="text-xs font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200" x-on:click="adding = false">
                                                {{ __('Cancel') }}
                                            </button>
                                        </div>
                                    </form>
                                </template>

                                <button type="button" x-show="!adding" x-on:click="adding = true"
                                    class="w-[280px] rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/70 dark:bg-slate-900/60 hover:bg-white dark:hover:bg-slate-900 px-4 py-3 flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-200 shadow-sm transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    <span>{{ __('Add a column') }}</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @elseif ($viewMode === 'table')
                <!-- Table View -->
                <div class="flex-1 p-4 sm:p-6 overflow-x-auto">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <tr>
                                    <th class="px-4 py-3 text-start w-10">{{ __('Done') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('Card') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('List') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('Labels') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('Priority') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('Dates') }}</th>
                                    <th class="px-4 py-3 text-start">{{ __('Assignees') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($allVisibleCards as $card)
                                    @php
                                        $prio = $card->priorityEnum();
                                        $colTitle = $columns->firstWhere('id', $card->column_id)?->title ?? '';
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40" wire:key="table-card-{{ $card->id }}">
                                        <td class="px-4 py-3">
                                            @if ($canEdit)
                                                <input type="checkbox" wire:click="toggleCardDone({{ $card->id }})" @checked($card->is_done)
                                                    class="size-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 cursor-pointer" />
                                            @else
                                                <span>{{ $card->is_done ? '✓' : '—' }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <button type="button"
                                                x-on:click="Livewire.dispatch('openModal', { component: 'modals.edit-card', arguments: { card: {{ $card->id }} } })"
                                                class="font-medium text-start hover:text-indigo-600 dark:hover:text-indigo-400 {{ $card->is_done ? 'line-through text-slate-400' : 'text-slate-900 dark:text-white' }}"
                                                dir="auto">
                                                {{ $card->title }}
                                            </button>
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($canEdit)
                                                <select wire:change="moveCardQuick({{ $card->id }}, $event.target.value)"
                                                    class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-1 text-xs text-slate-700 dark:text-slate-200">
                                                    @foreach ($columns as $colOption)
                                                        <option value="{{ $colOption->id }}" @selected($card->column_id === $colOption->id)>{{ $colOption->title }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="text-xs text-slate-600 dark:text-slate-300">{{ $colTitle }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($card->labels as $lbl)
                                                    <span class="rounded px-1.5 py-0.5 text-[11px] font-medium {{ $lbl->colorEnum()->pillClasses() }}" dir="auto">{{ $lbl->name }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($prio)
                                                <span class="rounded px-1.5 py-0.5 text-[11px] font-semibold {{ $prio->badgeClasses() }}">{{ $prio->label() }}</span>
                                            @else
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                            @if ($card->start_date || $card->due_date)
                                                {{ $card->start_date?->translatedFormat('M j') ?? '' }} {{ ($card->start_date && $card->due_date) ? '→' : '' }} {{ $card->due_date?->translatedFormat('M j') ?? '' }}
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex -space-x-1.5 rtl:space-x-reverse">
                                                @foreach ($card->assignees as $assignee)
                                                    <span title="{{ $assignee->name }}"
                                                        class="inline-flex size-6 items-center justify-center rounded-full bg-indigo-600 text-[10px] font-bold text-white ring-2 ring-white dark:ring-slate-900">
                                                        {{ mb_strtoupper(mb_substr($assignee->name, 0, 1)) }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                            {{ __('No cards match your current filters.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @elseif ($viewMode === 'calendar')
                <!-- Calendar View -->
                <div class="flex-1 p-4 sm:p-6">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ $calendarMonthLabel }}</h3>
                            <div class="flex items-center gap-1.5">
                                <x-secondary-button wire:click="prevMonth" class="py-1 px-2.5"><span class="rtl:rotate-180 inline-block">&larr;</span> {{ __('Prev') }}</x-secondary-button>
                                <x-secondary-button wire:click="currentMonth" class="py-1 px-2.5">{{ __('Today') }}</x-secondary-button>
                                <x-secondary-button wire:click="nextMonth" class="py-1 px-2.5">{{ __('Next') }} <span class="rtl:rotate-180 inline-block">&rarr;</span></x-secondary-button>
                            </div>
                        </div>

                        <div class="grid grid-cols-7 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                                <div class="py-2">{{ __($weekday) }}</div>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-7 divide-x rtl:divide-x-reverse divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($calendarDays as $day)
                                <div class="min-h-[120px] p-2 flex flex-col gap-1 {{ $day['inMonth'] ? 'bg-white dark:bg-slate-900' : 'bg-slate-50/70 dark:bg-slate-950/60 opacity-70' }}"
                                    x-data="{ scheduling: false, title: '', colId: '{{ $columns->first()?->id ?? '' }}' }">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex size-6 items-center justify-center rounded-full text-xs font-semibold {{ $day['isToday'] ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                                            {{ $day['day'] }}
                                        </span>

                                        @if ($canEdit && $columns->isNotEmpty())
                                            <button type="button" x-on:click="scheduling = !scheduling" title="{{ __('Schedule card') }}"
                                                class="text-xs font-bold text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 px-1">
                                                +
                                            </button>
                                        @endif
                                    </div>

                                    <div x-show="scheduling" x-cloak class="rounded-lg border border-indigo-200 dark:border-indigo-800 bg-indigo-50/50 dark:bg-indigo-950/40 p-1.5 space-y-1">
                                        <input type="text" x-model="title" placeholder="{{ __('Card title...') }}" dir="auto"
                                            class="w-full rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-1.5 py-1 text-[11px]" />
                                        <select x-model="colId"
                                            class="w-full rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-1 py-0.5 text-[10px]">
                                            @foreach ($columns as $cOpt)
                                                <option value="{{ $cOpt->id }}">{{ $cOpt->title }}</option>
                                            @endforeach
                                        </select>
                                        <div class="flex justify-end gap-1">
                                            <button type="button" x-on:click="scheduling = false" class="text-[10px] text-slate-500">{{ __('Cancel') }}</button>
                                            <button type="button"
                                                x-on:click="if (title.trim() && colId) { $wire.quickCreateCardOnDate('{{ $day['date'] }}', Number(colId), title); title = ''; scheduling = false; }"
                                                class="rounded bg-indigo-600 px-2 py-0.5 text-[10px] font-semibold text-white">{{ __('Add') }}</button>
                                        </div>
                                    </div>

                                    <div class="space-y-1 overflow-y-auto max-h-24">
                                        @foreach ($day['cards'] as $dayCard)
                                            <button type="button"
                                                x-on:click="Livewire.dispatch('openModal', { component: 'modals.edit-card', arguments: { card: {{ $dayCard->id }} } })"
                                                class="w-full text-start rounded-md px-2 py-1 text-[11px] font-medium truncate transition {{ $dayCard->is_done ? 'bg-emerald-50 text-emerald-700 line-through dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950/60 dark:text-indigo-200' }}"
                                                dir="auto">
                                                {{ $dayCard->title }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <!-- Analytics View -->
                <div class="flex-1 p-4 sm:p-6 space-y-6 max-w-6xl mx-auto w-full">
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Cards') }}</p>
                            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $analytics['total'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Open') }}</p>
                            <p class="mt-1 text-2xl font-bold text-indigo-600 dark:text-indigo-400">{{ $analytics['open'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Completed') }}</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $analytics['done'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Overdue') }}</p>
                            <p class="mt-1 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $analytics['overdue'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm col-span-2 sm:col-span-1">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Completion Rate') }}</p>
                            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $analytics['completion_rate'] ?? 0 }}%</p>
                        </div>
                    </div>

                    @if ($canUseAi)
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-indigo-200/80 dark:border-indigo-900/70 p-5 shadow-sm space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">✨ {{ __('AI Project Health & Executive Brief') }}</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Detect delivery bottlenecks, workload imbalances, and overdue risks.') }}</p>
                                </div>
                                <button type="button" wire:click="generateBoardAiReport" wire:loading.attr="disabled"
                                    class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition disabled:opacity-50">
                                    <span wire:loading.remove wire:target="generateBoardAiReport">{{ __('Generate AI Health Brief') }}</span>
                                    <span wire:loading wire:target="generateBoardAiReport">{{ __('Analyzing board...') }}</span>
                                </button>
                            </div>

                            @if ($aiBoardReport)
                                @php
                                    $statusBadge = match ($aiBoardReport['health_status'] ?? 'attention') {
                                        'healthy' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300',
                                        'at_risk' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300',
                                        default => 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300',
                                    };
                                    $statusLabel = match ($aiBoardReport['health_status'] ?? 'attention') {
                                        'healthy' => __('Healthy'),
                                        'at_risk' => __('At Risk'),
                                        default => __('Needs Attention'),
                                    };
                                @endphp
                                <div class="space-y-4 border-t border-slate-200 dark:border-slate-800 pt-4" dir="auto">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $statusBadge }}">
                                            {{ $statusLabel }}
                                        </span>
                                        <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $aiBoardReport['headline'] ?? '' }}</p>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                                        <div class="rounded-xl bg-rose-50/70 dark:bg-rose-950/20 p-3 space-y-1.5">
                                            <p class="font-bold text-rose-700 dark:text-rose-300">{{ __('Risks') }}</p>
                                            <ul class="list-disc ps-4 text-slate-700 dark:text-slate-300 space-y-1">
                                                @forelse ($aiBoardReport['risks'] ?? [] as $r)
                                                    <li>{{ $r }}</li>
                                                @empty
                                                    <li class="list-none text-slate-400">{{ __('No critical risks detected.') }}</li>
                                                @endforelse
                                            </ul>
                                        </div>
                                        <div class="rounded-xl bg-amber-50/70 dark:bg-amber-950/20 p-3 space-y-1.5">
                                            <p class="font-bold text-amber-800 dark:text-amber-300">{{ __('Bottlenecks') }}</p>
                                            <ul class="list-disc ps-4 text-slate-700 dark:text-slate-300 space-y-1">
                                                @forelse ($aiBoardReport['bottlenecks'] ?? [] as $b)
                                                    <li>{{ $b }}</li>
                                                @empty
                                                    <li class="list-none text-slate-400">{{ __('No bottlenecks detected.') }}</li>
                                                @endforelse
                                            </ul>
                                        </div>
                                        <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/20 p-3 space-y-1.5">
                                            <p class="font-bold text-emerald-700 dark:text-emerald-300">{{ __('Recommendations') }}</p>
                                            <ul class="list-disc ps-4 text-slate-700 dark:text-slate-300 space-y-1">
                                                @forelse ($aiBoardReport['recommendations'] ?? [] as $rec)
                                                    <li>{{ $rec }}</li>
                                                @empty
                                                    <li class="list-none text-slate-400">{{ __('No changes needed.') }}</li>
                                                @endforelse
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <!-- Cards per List -->
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-3">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Cards by List') }}</h3>
                            @php
                                $maxColCount = max(1, collect($analytics['byColumn'] ?? [])->max('total') ?? 1);
                            @endphp
                            <div class="space-y-2.5">
                                @forelse ($analytics['byColumn'] ?? [] as $colStat)
                                    <div>
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="font-medium text-slate-700 dark:text-slate-200 truncate" dir="auto">{{ $colStat['title'] }}</span>
                                            <span class="text-slate-500">{{ $colStat['done'] }}/{{ $colStat['total'] }}</span>
                                        </div>
                                        <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full bg-indigo-500 rounded-full" style="width: {{ (int) round(($colStat['total'] / $maxColCount) * 100) }}%"></div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">{{ __('No lists yet.') }}</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Cards per Label -->
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-3">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Cards by Label') }}</h3>
                            @php
                                $maxLblCount = max(1, collect($analytics['byLabel'] ?? [])->max('count') ?? 1);
                            @endphp
                            <div class="space-y-2.5">
                                @forelse ($analytics['byLabel'] ?? [] as $lblStat)
                                    <div>
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="font-medium text-slate-700 dark:text-slate-200 truncate" dir="auto">{{ $lblStat['name'] }}</span>
                                            <span class="text-slate-500">{{ $lblStat['count'] }}</span>
                                        </div>
                                        <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full rounded-full {{ $lblStat['color'] }}" style="width: {{ (int) round(($lblStat['count'] / $maxLblCount) * 100) }}%"></div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">{{ __('No labels defined.') }}</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Workload per Member -->
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-3">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Workload by Member') }}</h3>
                            @php
                                $maxMemberCount = max(1, collect($analytics['byMember'] ?? [])->max('count') ?? 1);
                            @endphp
                            <div class="space-y-2.5">
                                @forelse ($analytics['byMember'] ?? [] as $mStat)
                                    <div>
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="font-medium text-slate-700 dark:text-slate-200 truncate" dir="auto">{{ $mStat['name'] }}</span>
                                            <span class="text-slate-500">{{ __(':count cards', ['count' => $mStat['count']]) }}</span>
                                        </div>
                                        <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ (int) round(($mStat['count'] / $maxMemberCount) * 100) }}%"></div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">{{ __('No members yet.') }}</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Keyboard Shortcuts Cheat Sheet Modal -->
    <div x-show="showShortcuts" x-cloak
        x-on:click.self="showShortcuts = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
        <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Keyboard Shortcuts') }}</h3>
                <button type="button" x-on:click="showShortcuts = false" aria-label="{{ __('Close') }}" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">&times;</button>
            </div>

            <div class="grid grid-cols-1 gap-2 text-xs text-slate-700 dark:text-slate-200">
                <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-slate-800">
                    <span>{{ __('Global Command Palette') }}</span>
                    <kbd dir="ltr" class="rounded bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono">Ctrl / Cmd + K</kbd>
                </div>
                <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-slate-800">
                    <span>{{ __('Focus Board Filter') }}</span>
                    <kbd dir="ltr" class="rounded bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono">/</kbd>
                </div>
                <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-slate-800">
                    <span>{{ __('Toggle Board Switcher Sidebar') }}</span>
                    <kbd dir="ltr" class="rounded bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono">b</kbd>
                </div>
                <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-slate-800">
                    <span>{{ __('Hover Card: Assign / Unassign Yourself') }}</span>
                    <kbd dir="ltr" class="rounded bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono">Space</kbd>
                </div>
                <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-slate-800">
                    <span>{{ __('Hover Card: Mark Done / Reopen') }}</span>
                    <kbd dir="ltr" class="rounded bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono">e</kbd>
                </div>
                <div class="flex items-center justify-between py-1 border-b border-slate-100 dark:border-slate-800">
                    <span>{{ __('Hover Card: Watch / Unwatch') }}</span>
                    <kbd dir="ltr" class="rounded bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono">s</kbd>
                </div>
                <div class="flex items-center justify-between py-1">
                    <span>{{ __('Hover Card: Archive Card') }}</span>
                    <kbd dir="ltr" class="rounded bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono">c</kbd>
                </div>
            </div>
        </div>
    </div>
</div>
