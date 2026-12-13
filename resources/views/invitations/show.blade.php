<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 dark:text-white leading-tight">
            {{ __('Board Invitation') }}
        </h2>
    </x-slot>

    <div class="py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-lg mx-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
            <div class="h-2.5 {{ $board->themeEnum()->accentBarClasses() }}"></div>

            <div class="p-6 sm:p-8 space-y-5">
                @if (session('error'))
                    <div class="rounded-lg border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/50 p-3 text-sm text-rose-700 dark:text-rose-300">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                        {{ __('You\'ve been invited') }}
                    </p>
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white" dir="auto">
                        {{ $board->title }}
                    </h1>
                    @if ($board->description)
                        <p class="text-sm text-slate-600 dark:text-slate-300" dir="auto">
                            {{ $board->description }}
                        </p>
                    @endif
                </div>

                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 p-4 text-sm space-y-1.5 text-slate-600 dark:text-slate-300">
                    <div>
                        {{ __('Invited by:') }} <span class="font-semibold text-slate-900 dark:text-white">{{ $invitation->inviter?->name ?? __('Board owner') }}</span>
                    </div>
                    <div>
                        {{ __('Access level:') }}
                        <span class="inline-flex items-center rounded-full bg-indigo-50 dark:bg-indigo-950/70 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                            {{ __($invitation->permission) }}
                        </span>
                    </div>
                    @if ($invitation->email)
                        <div>
                            {{ __('Target email:') }} <span class="font-medium text-slate-900 dark:text-white">{{ $invitation->email }}</span>
                        </div>
                    @endif
                </div>

                @if ($emailMismatch)
                    <div class="rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/50 p-3.5 text-sm text-amber-800 dark:text-amber-300">
                        {!! __('This invitation was issued for :invited, while you are signed in as :current.', [
                            'invited' => '<strong>' . e($invitation->email) . '</strong>',
                            'current' => '<strong>' . e(auth()->user()->email) . '</strong>',
                        ]) !!}
                    </div>
                @elseif (! $isActive)
                    <div class="rounded-lg border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/50 p-3.5 text-sm text-rose-700 dark:text-rose-300">
                        {{ __('This invitation link has expired or has already been claimed.') }}
                    </div>
                @elseif ($alreadyMember)
                    <div class="flex items-center justify-between gap-3 pt-2">
                        <span class="text-sm text-emerald-600 dark:text-emerald-400 font-medium">{{ __('You already have access to this board.') }}</span>
                        <a href="{{ route('boards.show', $board) }}" wire:navigate
                            class="inline-flex items-center rounded-lg bg-indigo-600 hover:bg-indigo-500 px-4 py-2 text-sm font-semibold text-white transition">
                            {{ __('Open Board') }}
                        </a>
                    </div>
                @else
                    <form method="POST" action="{{ route('boards.invitations.accept', $invitation->token) }}" class="flex items-center justify-end gap-3 pt-2">
                        @csrf
                        <a href="{{ route('dashboard') }}" wire:navigate
                            class="rounded-lg border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                            {{ __('Decline') }}
                        </a>
                        <x-primary-button>{{ __('Accept & Join Board') }}</x-primary-button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
