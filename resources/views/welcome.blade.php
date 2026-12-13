<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'TreoThings') }} — {{ __('Visual Kanban Workspace') }}</title>

        <script>
            (function () {
                const stored = localStorage.getItem('theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored ? stored === 'dark' : prefersDark) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
        @if (app()->getLocale() === 'fa')
            <link href="https://fonts.bunny.net/css?family=vazirmatn:400,500,600,700&display=swap" rel="stylesheet" />
        @endif

        <!-- Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased font-sans bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 transition-colors duration-150">
        <div class="relative min-h-screen overflow-hidden flex flex-col">
            <!-- Ambient background accents -->
            <div class="pointer-events-none absolute -top-40 start-1/2 -translate-x-1/2 h-[420px] w-[860px] rounded-full bg-gradient-to-tr from-indigo-500/15 via-sky-400/10 to-purple-500/15 blur-3xl"></div>

            <!-- Navbar -->
            <header class="relative z-10 border-b border-slate-200/70 dark:border-slate-800/80 bg-white/80 dark:bg-slate-950/80 backdrop-blur">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                    <a href="/" class="flex items-center gap-2.5 text-indigo-600 dark:text-indigo-400">
                        <x-application-logo class="size-8 fill-current" />
                        <span class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('TreoThings') }}</span>
                    </a>

                    <div class="flex items-center gap-3">
                        <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'fa' ? 'en' : 'fa') }}">
                            @csrf
                            <button type="submit"
                                class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:border-indigo-400 transition">
                                {{ app()->getLocale() === 'fa' ? 'EN' : 'فارسی' }}
                            </button>
                        </form>

                        <button type="button"
                            onclick="window.toggleTheme && window.toggleTheme()"
                            aria-label="{{ __('Toggle dark mode') }}"
                            class="inline-flex items-center justify-center rounded-lg p-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-100 dark:hover:bg-slate-800 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5 dark:hidden">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                            </svg>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5 hidden dark:block">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                            </svg>
                        </button>

                        @if (Route::has('login'))
                            @auth
                                <a href="{{ route('dashboard') }}"
                                    class="inline-flex items-center rounded-lg bg-indigo-600 hover:bg-indigo-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition">
                                    {{ __('Go to Dashboard') }}
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                    class="rounded-lg px-3.5 py-2 text-sm font-medium text-slate-700 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition">
                                    {{ __('Log in') }}
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}"
                                        class="inline-flex items-center rounded-lg bg-indigo-600 hover:bg-indigo-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition">
                                        {{ __('Get Started') }}
                                    </a>
                                @endif
                            @endauth
                        @endif
                    </div>
                </div>
            </header>

            <!-- Hero + Visual Preview -->
            <main class="relative z-10 flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20 w-full">
                <div class="grid lg:grid-cols-12 gap-12 items-center">
                    <div class="lg:col-span-6 space-y-6">
                        <span class="inline-flex items-center gap-2 rounded-full bg-indigo-50 dark:bg-indigo-950/60 px-3.5 py-1 text-xs font-semibold text-indigo-700 dark:text-indigo-300 ring-1 ring-indigo-200 dark:ring-indigo-800/70">
                            {{ __('Fast, collaborative task boards') }}
                        </span>

                        <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 dark:text-white leading-[1.18]">
                            {{ __('Organize projects with clarity, momentum, and zero clutter.') }}
                        </h1>

                        <p class="text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed max-w-xl">
                            {{ __('TreoThings brings drag-and-drop kanban lanes, checklists, labels, due dates, Markdown notes, and role-based team sharing into a fast, distraction-free workspace.') }}
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-2">
                            @auth
                                <a href="{{ route('dashboard') }}"
                                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-6 py-3 text-sm font-semibold text-white shadow-md shadow-indigo-500/20 transition">
                                    <span>{{ __('Open Workspace') }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4 rtl:rotate-180">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            @else
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}"
                                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-6 py-3 text-sm font-semibold text-white shadow-md shadow-indigo-500/20 transition">
                                        <span>{{ __('Create Free Account') }}</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4 rtl:rotate-180">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                        </svg>
                                    </a>
                                @endif
                                @if (Route::has('login'))
                                    <a href="{{ route('login') }}"
                                        class="inline-flex items-center rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 px-6 py-3 text-sm font-semibold text-slate-700 dark:text-slate-200 transition">
                                        {{ __('Sign In') }}
                                    </a>
                                @endif
                            @endauth
                        </div>
                    </div>

                    <!-- Miniature Kanban Mockup -->
                    <div class="lg:col-span-6">
                        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white/90 dark:bg-slate-900/90 p-5 shadow-xl">
                            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200/80 dark:border-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <span class="size-3 rounded-full bg-indigo-500"></span>
                                    <span class="font-semibold text-sm text-slate-900 dark:text-white">{{ __('Product Launch') }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/70 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-300">{{ __('Live') }}</span>
                                    <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ __('3 lanes') }}</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 p-3 space-y-2.5">
                                    <div class="flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        <span>{{ __('To Do') }}</span>
                                        <span class="text-slate-400">2</span>
                                    </div>
                                    <div class="rounded-lg bg-white dark:bg-slate-900 p-2.5 border border-slate-200/70 dark:border-slate-700/70 shadow-sm space-y-1.5">
                                        <span class="inline-block rounded bg-indigo-100 dark:bg-indigo-950/70 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300">{{ __('Design') }}</span>
                                        <p class="text-xs font-medium text-slate-800 dark:text-slate-100">{{ __('Dark mode theme tokens') }}</p>
                                        <div class="flex items-center justify-between text-[10px] text-slate-400">
                                            <span>{{ __('3/4 subtasks') }}</span>
                                            <span class="text-amber-600 dark:text-amber-400 font-medium">{{ __('High') }}</span>
                                        </div>
                                    </div>
                                    <div class="rounded-lg bg-white dark:bg-slate-900 p-2.5 border border-slate-200/70 dark:border-slate-700/70 shadow-sm space-y-1.5">
                                        <span class="inline-block rounded bg-sky-100 dark:bg-sky-950/70 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 dark:text-sky-300">{{ __('API') }}</span>
                                        <p class="text-xs font-medium text-slate-800 dark:text-slate-100">{{ __('Batch reorder queries') }}</p>
                                    </div>
                                </div>

                                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 p-3 space-y-2.5">
                                    <div class="flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        <span>{{ __('In Progress') }}</span>
                                        <span class="text-slate-400">1</span>
                                    </div>
                                    <div class="rounded-lg bg-white dark:bg-slate-900 p-2.5 border border-slate-200/70 dark:border-slate-700/70 shadow-sm space-y-1.5">
                                        <span class="inline-block rounded bg-rose-100 dark:bg-rose-950/70 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:text-rose-300">{{ __('Release') }}</span>
                                        <p class="text-xs font-medium text-slate-800 dark:text-slate-100">{{ __('QA & smoke checks') }}</p>
                                        <div class="text-[10px] text-rose-600 dark:text-rose-400 font-medium">{{ __('Due today') }}</div>
                                    </div>
                                </div>

                                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 p-3 space-y-2.5">
                                    <div class="flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        <span>{{ __('Done') }}</span>
                                        <span class="text-slate-400">1</span>
                                    </div>
                                    <div class="rounded-lg bg-white dark:bg-slate-900 p-2.5 border border-slate-200/70 dark:border-slate-700/70 shadow-sm opacity-75 space-y-1">
                                        <span class="inline-block rounded bg-emerald-100 dark:bg-emerald-950/70 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Setup') }}</span>
                                        <p class="text-xs font-medium line-through text-slate-500">{{ __('PostgreSQL indexes') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feature Highlights -->
                <section class="mt-20 grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
                        <div class="size-9 rounded-lg bg-indigo-50 dark:bg-indigo-950/70 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6Z" />
                            </svg>
                        </div>
                        <h3 class="font-semibold text-slate-900 dark:text-white">{{ __('Drag & Drop Lanes') }}</h3>
                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">{{ __('Reorder columns and move cards effortlessly with batched database persistence.') }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
                        <div class="size-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/70 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <h3 class="font-semibold text-slate-900 dark:text-white">{{ __('Rich Task Cards') }}</h3>
                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">{{ __('Add colored labels, priorities, due dates, checklists, and Markdown notes.') }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
                        <div class="size-9 rounded-lg bg-amber-50 dark:bg-amber-950/70 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                        </div>
                        <h3 class="font-semibold text-slate-900 dark:text-white">{{ __('Friend Sharing & Roles') }}</h3>
                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">{{ __('Invite friends to any board with granular View or Edit access controls.') }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
                        <div class="size-9 rounded-lg bg-purple-50 dark:bg-purple-950/70 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </div>
                        <h3 class="font-semibold text-slate-900 dark:text-white">{{ __('Search, Dark Mode & RTL') }}</h3>
                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">{{ __('Filter boards instantly, switch themes anytime, and write naturally in RTL or LTR.') }}</p>
                    </div>
                </section>
            </main>

            <footer class="relative z-10 border-t border-slate-200/70 dark:border-slate-800/80 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                {{ __('TreoThings') }} &middot; {{ __('Built with Laravel :version & Livewire', ['version' => Illuminate\Foundation\Application::VERSION]) }}
            </footer>
        </div>
    </body>
</html>
