<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $board->title }} — TreoThings</title>

        <script>
            (function () {
                const stored = localStorage.getItem('theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored ? stored === 'dark' : prefersDark) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @if (app()->getLocale() === 'fa')
            <link href="https://fonts.bunny.net/css?family=vazirmatn:400,500,600,700&display=swap" rel="stylesheet" />
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
        <div class="{{ $board->themeEnum()->canvasClasses() }} min-h-screen flex flex-col w-full max-w-full overflow-x-hidden">
            <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 py-3.5">
                <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <a href="/" class="text-indigo-600 dark:text-indigo-400 shrink-0">
                            <x-application-logo class="size-8 fill-current" />
                        </a>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h1 class="font-bold text-lg text-slate-900 dark:text-white truncate" dir="auto">
                                    {{ $board->title }}
                                </h1>
                                <span class="rounded-full bg-indigo-50 dark:bg-indigo-950/70 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 dark:text-indigo-300 shrink-0">
                                    {{ __('Public Read-Only') }}
                                </span>
                            </div>
                            @if ($board->description)
                                <p class="text-xs text-slate-500 dark:text-slate-400 truncate" dir="auto">{{ $board->description }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'fa' ? 'en' : 'fa') }}">
                            @csrf
                            <button type="submit"
                                class="rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:border-indigo-400 transition">
                                {{ app()->getLocale() === 'fa' ? 'EN' : 'فارسی' }}
                            </button>
                        </form>

                        @auth
                            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline shrink-0">
                                {{ __('My Workspace') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-lg bg-indigo-600 hover:bg-indigo-500 px-3.5 py-1.5 text-xs font-semibold text-white transition shrink-0">
                                {{ __('Sign in') }}
                            </a>
                        @endauth
                    </div>
                </div>
            </header>

            <main class="flex-1 w-full p-4 sm:p-6 overflow-x-auto kanban-scroll">
                <div class="flex w-max gap-5 items-start">
                    @foreach ($columns as $column)
                        <div class="w-[290px] bg-slate-50/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 rounded-xl shadow-sm flex flex-col max-h-[calc(100vh-120px)]">
                            <div class="px-3.5 py-3 border-b border-slate-200/70 dark:border-slate-800 flex items-center justify-between gap-2">
                                <span class="font-semibold text-sm text-slate-800 dark:text-slate-100 truncate" dir="auto">
                                    {{ $column->title }}
                                </span>
                                <span class="rounded-full bg-slate-200/80 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                    {{ $column->cards->count() }}
                                </span>
                            </div>

                            <div class="p-2.5 space-y-2 overflow-y-auto kanban-scroll">
                                @foreach ($column->cards as $card)
                                    @php
                                        $coverColor = $card->coverColorEnum();
                                        $priority = $card->priorityEnum();
                                        $totalSubtasks = $card->subtasks->count();
                                        $doneSubtasks = $card->subtasks->where('is_completed', true)->count();
                                    @endphp
                                    <div class="rounded-xl bg-white dark:bg-slate-800/90 border border-slate-200/90 dark:border-slate-700/80 overflow-hidden shadow-sm">
                                        @if ($coverColor)
                                            <div class="h-3 {{ $coverColor->swatchClasses() }}"></div>
                                        @endif
                                        <div class="px-3 py-2.5 space-y-2">
                                            @if ($card->labels->isNotEmpty())
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach ($card->labels as $label)
                                                        <span class="rounded-md px-2 py-0.5 text-[11px] font-medium {{ $label->colorEnum()->pillClasses() }}" dir="auto">
                                                            {{ $label->name }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif

                                            <p class="text-sm font-medium {{ $card->is_done ? 'line-through text-slate-400' : 'text-slate-800 dark:text-slate-100' }}" dir="auto">
                                                {{ $card->title }}
                                            </p>

                                            @if ($priority || $card->due_date || $totalSubtasks > 0)
                                                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                                    @if ($priority)
                                                        <span class="rounded-md px-1.5 py-0.5 font-semibold {{ $priority->badgeClasses() }}">{{ $priority->label() }}</span>
                                                    @endif
                                                    @if ($card->due_date)
                                                        <span class="rounded-md bg-slate-100 dark:bg-slate-700 px-1.5 py-0.5 text-slate-600 dark:text-slate-300">{{ $card->due_date->translatedFormat('M j') }}</span>
                                                    @endif
                                                    @if ($totalSubtasks > 0)
                                                        <span class="rounded-md bg-slate-100 dark:bg-slate-700 px-1.5 py-0.5 text-slate-600 dark:text-slate-300">{{ $doneSubtasks }}/{{ $totalSubtasks }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </main>
        </div>
    </body>
</html>
