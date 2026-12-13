@props(['card', 'canEdit' => false])

@php
    $priority = $card->priorityEnum();
    $coverColor = $card->coverColorEnum();
    $coverAttachment = $card->coverAttachment();
    $isFullCover = $card->cover_size === 'full' && ($coverColor !== null || $coverAttachment !== null);

    $totalSubtasks = $card->subtasks->count();
    $doneSubtasks = $card->subtasks->where('is_completed', true)->count();
    $commentsCount = (int) ($card->comments_count ?? 0);
    $attachmentsCount = (int) ($card->attachments_count ?? $card->attachments->count());
    $isWatching = $card->watchers->contains('id', auth()->id());

    $visibleCustomFields = $card->customFieldValues->filter(function ($cfv) {
        if (! $cfv->field || ! $cfv->field->show_on_card) {
            return false;
        }
        if ($cfv->field->type === 'checkbox') {
            return filter_var($cfv->value, FILTER_VALIDATE_BOOLEAN);
        }

        return filled($cfv->value);
    });

    $hasMeta = $priority !== null
        || $card->due_date !== null
        || $card->start_date !== null
        || $totalSubtasks > 0
        || filled($card->notes)
        || $commentsCount > 0
        || $attachmentsCount > 0
        || $isWatching
        || $card->assignees->isNotEmpty();

    $cardSurfaceClasses = $isFullCover && $coverColor
        ? $coverColor->swatchClasses() . ' text-white border-transparent'
        : 'bg-white dark:bg-slate-800/90 border-slate-200/90 dark:border-slate-700/80';
@endphp

<div
    x-data="{ done: @js((bool) $card->is_done) }"
    x-effect="done = @js((bool) $card->is_done)"
    @mouseenter="hoveredCardId = {{ $card->id }}"
    @mouseleave="if (hoveredCardId === {{ $card->id }}) hoveredCardId = null"
    wire:sortable-group.handle
    x-on:click="Livewire.dispatch('openModal', { component: 'modals.edit-card', arguments: { card: {{ $card->id }} } })"
    class="group relative overflow-hidden rounded-xl border shadow-sm hover:shadow hover:border-indigo-300 dark:hover:border-indigo-600/80 transition cursor-pointer select-none {{ $cardSurfaceClasses }}"
    :class="done ? 'opacity-65' : ''"
>
    @if (! $isFullCover)
        @if ($coverColor)
            <div class="h-2.5 w-full {{ $coverColor->swatchClasses() }}"></div>
        @elseif ($coverAttachment)
            <img src="{{ $coverAttachment->serveUrl() }}" alt="" class="w-full h-28 object-cover" />
        @endif
    @elseif ($coverAttachment)
        <div class="relative">
            <img src="{{ $coverAttachment->serveUrl() }}" alt="" class="w-full h-36 object-cover" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-transparent"></div>
        </div>
    @endif

    <div class="{{ ($isFullCover && $coverAttachment) ? 'relative -mt-14 z-10 text-white' : '' }} px-3 py-2.5 space-y-2">
        @if ($card->is_template || $card->labels->isNotEmpty())
            <div class="flex flex-wrap gap-1">
                @if ($card->is_template)
                    <span class="inline-flex items-center rounded-md bg-violet-100 text-violet-700 dark:bg-violet-950/70 dark:text-violet-300 px-1.5 py-0.5 text-[10px] font-semibold">
                        {{ __('Template') }}
                    </span>
                @endif
                @foreach ($card->labels as $label)
                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-medium {{ $label->colorEnum()->pillClasses() }}" dir="auto">
                        {{ $label->name }}
                    </span>
                @endforeach
            </div>
        @endif

        <div class="flex items-start gap-2.5">
            @if ($canEdit)
                <input
                    type="checkbox"
                    title="{{ __('Mark task as done') }}"
                    x-on:click.stop="done = !done"
                    wire:click.stop="toggleCardDone({{ $card->id }})"
                    :checked="done"
                    class="mt-0.5 size-4 rounded border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-indigo-600 focus:ring-indigo-500 cursor-pointer shrink-0"
                />
            @else
                <span class="mt-1 size-2.5 rounded-full shrink-0 {{ $card->is_done ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}"></span>
            @endif

            <span
                dir="auto"
                class="flex-1 text-sm font-medium leading-snug break-words"
                :class="done ? 'line-through opacity-75' : '{{ ($isFullCover) ? 'text-white' : 'text-slate-800 dark:text-slate-100' }}'"
            >
                {{ $card->title }}
            </span>
        </div>

        @if ($visibleCustomFields->isNotEmpty())
            <div class="flex flex-wrap gap-1">
                @foreach ($visibleCustomFields as $cfv)
                    <span class="inline-flex items-center gap-1 rounded bg-slate-100 dark:bg-slate-700/80 px-1.5 py-0.5 text-[10px] font-medium text-slate-700 dark:text-slate-200" dir="auto">
                        @if ($cfv->field->type === 'checkbox')
                            <span>&#10003; {{ $cfv->field->name }}</span>
                        @else
                            <span class="opacity-70">{{ $cfv->field->name }}:</span>
                            <span>{{ $cfv->value }}</span>
                        @endif
                    </span>
                @endforeach
            </div>
        @endif

        @if ($hasMeta)
            <div class="flex flex-wrap items-center gap-1.5 pt-0.5 text-[11px]">
                @if ($priority)
                    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 font-semibold {{ $priority->badgeClasses() }}">
                        {{ $priority->label() }}
                    </span>
                @endif

                @if ($card->start_date || $card->due_date)
                    @php
                        $dueClasses = match (true) {
                            $card->is_done => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800/70',
                            $card->isOverdue() => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800/70',
                            $card->isDueToday() => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-800/70',
                            default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-slate-700/70 dark:text-slate-300 dark:ring-slate-600',
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 font-medium {{ $dueClasses }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                        <span>
                            @if ($card->start_date && $card->due_date)
                                {{ $card->start_date->translatedFormat('M j') }} <span class="rtl:rotate-180 inline-block">&rarr;</span> {{ $card->due_date->translatedFormat('M j') }}
                            @elseif ($card->due_date)
                                {{ $card->due_date->translatedFormat('M j') }}
                            @else
                                {{ __('Starts :date', ['date' => $card->start_date->translatedFormat('M j')]) }}
                            @endif
                        </span>
                    </span>
                @endif

                @if ($totalSubtasks > 0)
                    <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 font-medium {{ $doneSubtasks === $totalSubtasks ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800/70' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-slate-700/70 dark:text-slate-300 dark:ring-slate-600' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        <span>{{ $doneSubtasks }}/{{ $totalSubtasks }}</span>
                    </span>
                @endif

                @if ($attachmentsCount > 0)
                    <span class="inline-flex items-center gap-0.5 opacity-80" title="{{ __('Attachments') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                        </svg>
                        <span>{{ $attachmentsCount }}</span>
                    </span>
                @endif

                @if ($commentsCount > 0)
                    <span class="inline-flex items-center gap-0.5 opacity-80" title="{{ __('Comments') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                        </svg>
                        <span>{{ $commentsCount }}</span>
                    </span>
                @endif

                @if ($isWatching)
                    <span class="inline-flex items-center opacity-80" title="{{ __('Watching this card') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </span>
                @endif

                @if (filled($card->notes))
                    <span class="inline-flex items-center opacity-70" title="{{ __('Has notes') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                        </svg>
                    </span>
                @endif

                @if ($card->assignees->isNotEmpty())
                    <div class="flex items-center -space-x-1.5 rtl:space-x-reverse ms-auto">
                        @foreach ($card->assignees->take(3) as $assignee)
                            <span title="{{ $assignee->name }}"
                                class="inline-flex size-5 items-center justify-center rounded-full bg-indigo-600 text-[10px] font-bold text-white ring-2 ring-white dark:ring-slate-800">
                                {{ mb_strtoupper(mb_substr($assignee->name, 0, 1)) }}
                            </span>
                        @endforeach
                        @if ($card->assignees->count() > 3)
                            <span class="inline-flex size-5 items-center justify-center rounded-full bg-slate-200 dark:bg-slate-700 text-[9px] font-bold text-slate-700 dark:text-slate-200 ring-2 ring-white dark:ring-slate-800">
                                +{{ $card->assignees->count() - 3 }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
