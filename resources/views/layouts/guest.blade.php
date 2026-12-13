<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'TreoThings') }}</title>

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
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @if (app()->getLocale() === 'fa')
            <link href="https://fonts.bunny.net/css?family=vazirmatn:400,500,600,700&display=swap" rel="stylesheet" />
        @endif

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 dark:text-slate-100 antialiased">
        <div class="relative min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-slate-100 dark:bg-slate-950">
            <div class="absolute top-4 end-4">
                <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'fa' ? 'en' : 'fa') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:border-indigo-400 transition">
                        {{ app()->getLocale() === 'fa' ? 'English' : 'فارسی' }}
                    </button>
                </form>
            </div>

            <div>
                <a href="/" wire:navigate class="flex items-center gap-2.5 text-indigo-600 dark:text-indigo-400">
                    <x-application-logo class="w-14 h-14 fill-current" />
                    <span class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('TreoThings') }}</span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-5 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-md overflow-hidden sm:rounded-xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
