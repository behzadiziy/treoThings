<x-modal-wrapper :title="$canEdit ? __('Edit Card') : __('Card Details')">
    <div class="space-y-4">
        <!-- Cover Banner Preview -->
        @if ($cover_type === 'color' && $card->coverColorEnum())
            <div class="h-10 w-full rounded-xl {{ $card->coverColorEnum()->swatchClasses() }} shadow-inner"></div>
        @elseif ($cover_type === 'image' && $card->coverAttachment())
            <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800">
                <img src="{{ $card->coverAttachment()->serveUrl() }}" alt="{{ $card->title }}" class="w-full h-36 object-cover" />
            </div>
        @endif

        <!-- Quick Header Toolbar (Watch / Template / Card Buttons) -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="toggleWatch"
                    class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium transition {{ $isWatching ? 'border-indigo-400 bg-indigo-50 text-indigo-700 dark:border-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <span>{{ $isWatching ? __('Watching') : __('Watch') }}</span>
                </button>

                @if ($canEdit)
                    <button type="button" wire:click="toggleTemplate"
                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium transition {{ $is_template ? 'border-violet-400 bg-violet-50 text-violet-700 dark:border-violet-700 dark:bg-violet-950/60 dark:text-violet-300' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                        <span>{{ $is_template ? __('Template Card') . ' ✓' : __('Make Template') }}</span>
                    </button>
                @elseif ($is_template)
                    <span class="inline-flex items-center rounded-lg bg-violet-100 dark:bg-violet-950/60 px-2.5 py-1 text-xs font-medium text-violet-700 dark:text-violet-300">
                        {{ __('Template') }}
                    </span>
                @endif
            </div>

            @if ($canEdit && $cardButtons->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($cardButtons as $btn)
                        <button type="button" wire:click="runCardButton({{ $btn->id }})"
                            class="inline-flex items-center gap-1 rounded-lg bg-amber-100 hover:bg-amber-200 dark:bg-amber-950/60 dark:hover:bg-amber-900/70 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:text-amber-300 transition">
                            <span>&#9889;</span>
                            <span>{{ $btn->name }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        @php
            $allChecklistItems = $checklists->flatMap->items->concat($orphanItems);
            $totalChecklistItems = $allChecklistItems->count();
            $doneChecklistItems = $allChecklistItems->where('is_completed', true)->count();
        @endphp

        <!-- Modal Tabs -->
        <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 dark:border-slate-700">
            <button type="button" wire:click="$set('activeTab', 'details')"
                class="px-3 py-2 text-xs font-semibold border-b-2 transition {{ $activeTab === 'details' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                {{ __('Details') }}
            </button>
            <button type="button" wire:click="$set('activeTab', 'checklists')"
                class="px-3 py-2 text-xs font-semibold border-b-2 transition flex items-center gap-1.5 {{ $activeTab === 'checklists' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                <span>{{ __('Checklists') }}</span>
                @if ($totalChecklistItems > 0)
                    <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 text-[10px]">{{ $doneChecklistItems }}/{{ $totalChecklistItems }}</span>
                @endif
            </button>
            <button type="button" wire:click="$set('activeTab', 'attachments')"
                class="px-3 py-2 text-xs font-semibold border-b-2 transition flex items-center gap-1.5 {{ $activeTab === 'attachments' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                <span>{{ __('Attachments') }}</span>
                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 text-[10px]">{{ $attachments->count() }}</span>
            </button>
            <button type="button" wire:click="$set('activeTab', 'comments')"
                class="px-3 py-2 text-xs font-semibold border-b-2 transition flex items-center gap-1.5 {{ $activeTab === 'comments' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                <span>{{ __('Comments') }}</span>
                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 text-[10px]">{{ $comments->count() }}</span>
            </button>
            <button type="button" wire:click="$set('activeTab', 'activity')"
                class="px-3 py-2 text-xs font-semibold border-b-2 transition flex items-center gap-1.5 {{ $activeTab === 'activity' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                <span>{{ __('Activity') }}</span>
                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 text-[10px]">{{ $activities->count() }}</span>
            </button>
        </div>

        @if ($activeTab === 'details')
            <div class="space-y-6">
                <form wire:submit="updateCard" class="space-y-4">
                    <!-- Title & Completion -->
                    <div>
                        <x-input-label for="edit-card-title" :value="__('Title')" />
                        <div class="mt-1 flex items-center gap-3">
                            @if ($canEdit)
                                <input type="checkbox" wire:model="editCardForm.is_done"
                                    title="{{ __('Mark task as done') }}"
                                    class="size-5 shrink-0 rounded border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-indigo-600 focus:ring-indigo-500 focus:ring-offset-0 cursor-pointer" />
                            @endif
                            <x-text-input id="edit-card-title" dir="auto" class="w-full" :disabled="! $canEdit"
                                wire:model="editCardForm.title" />
                        </div>
                        <x-input-error :messages="$errors->get('editCardForm.title')" class="mt-1" />
                    </div>

                    <!-- Priority, Start Date & Due Date -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <x-input-label for="edit-card-priority" :value="__('Priority')" />
                            <x-select id="edit-card-priority" wire:model="editCardForm.priority" :disabled="! $canEdit" class="mt-1">
                                <option value="">{{ __('None') }}</option>
                                @foreach ($priorities as $priorityOption)
                                    <option value="{{ $priorityOption->value }}">{{ $priorityOption->label() }}</option>
                                @endforeach
                            </x-select>
                            <x-input-error :messages="$errors->get('editCardForm.priority')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="edit-card-start-date" :value="__('Start Date')" />
                            <x-text-input id="edit-card-start-date" type="date" dir="ltr" wire:model="start_date" :disabled="! $canEdit" class="w-full mt-1" />
                            <x-input-error :messages="$errors->get('start_date')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="edit-card-due-date" :value="__('Due Date')" />
                            <x-text-input id="edit-card-due-date" type="date" dir="ltr" wire:model="editCardForm.due_date" :disabled="! $canEdit" class="w-full mt-1" />
                            <x-input-error :messages="$errors->get('editCardForm.due_date')" class="mt-1" />
                        </div>
                    </div>

                    <!-- Notes with Markdown Write/Preview -->
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <x-input-label for="edit-card-notes" :value="__('Notes (Markdown supported)')" />
                            @if ($canEdit)
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($canUseAi)
                                        <button type="button" wire:click="aiExpandCard" wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1 rounded-md border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/60 px-2 py-1 text-[11px] font-semibold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/70 transition disabled:opacity-50">
                                            <span>✨ {{ __('AI Expand') }}</span>
                                        </button>
                                        <button type="button" wire:click="aiImproveNotes" wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1 rounded-md border border-violet-200 dark:border-violet-800 bg-violet-50 dark:bg-violet-950/60 px-2 py-1 text-[11px] font-semibold text-violet-700 dark:text-violet-300 hover:bg-violet-100 dark:hover:bg-violet-900/70 transition disabled:opacity-50">
                                            <span>✨ {{ __('Rewrite Notes') }}</span>
                                        </button>
                                        <button type="button" wire:click="aiSuggestMetadata" wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1 rounded-md border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/60 px-2 py-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/70 transition disabled:opacity-50">
                                            <span>✨ {{ __('AI Auto-Assign & Tag') }}</span>
                                        </button>
                                    @endif

                                    <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-xs">
                                        <button type="button" wire:click="$set('previewNotes', false)"
                                            class="rounded-md px-2.5 py-1 font-medium transition {{ ! $previewNotes ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400' }}">
                                            {{ __('Write') }}
                                        </button>
                                        <button type="button" wire:click="$set('previewNotes', true)"
                                            class="rounded-md px-2.5 py-1 font-medium transition {{ $previewNotes ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400' }}">
                                            {{ __('Preview') }}
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if ($aiSuggestionReason)
                            <div class="mb-2 rounded-lg border border-emerald-200 dark:border-emerald-800/80 bg-emerald-50/70 dark:bg-emerald-950/30 px-3 py-1.5 text-xs text-emerald-800 dark:text-emerald-300" dir="auto">
                                ✨ {{ $aiSuggestionReason }}
                            </div>
                        @endif

                        @if ($canEdit && ! $previewNotes)
                            <x-textarea id="edit-card-notes" placeholder="{{ __('Write Markdown notes, links, or details...') }}" dir="auto"
                                class="w-full" wire:model="editCardForm.notes" rows="4" />
                        @else
                            <div class="min-h-[96px] rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 p-3 card-markdown" dir="auto">
                                @if (filled($renderedNotes))
                                    {!! $renderedNotes !!}
                                @else
                                    <p class="text-xs text-slate-400 dark:text-slate-500 italic">{{ __('No notes added yet.') }}</p>
                                @endif
                            </div>
                        @endif
                        <x-input-error :messages="$errors->get('editCardForm.notes')" class="mt-1" />
                    </div>

                    @if ($canEdit)
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <div class="flex items-center gap-2">
                                <x-primary-button>{{ __('Save Changes') }}</x-primary-button>
                                <x-secondary-button wire:click="archiveCard">{{ __('Archive') }}</x-secondary-button>
                            </div>

                            @if (! $confirmingDelete)
                                <button type="button" wire:click="$set('confirmingDelete', true)"
                                    class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline">
                                    {{ __('Delete card') }}
                                </button>
                            @else
                                <div class="flex items-center gap-2">
                                    <x-danger-button type="button" wire:click="deleteCard">{{ __('Confirm Delete') }}</x-danger-button>
                                    <x-secondary-button wire:click="$set('confirmingDelete', false)">{{ __('Cancel') }}</x-secondary-button>
                                </div>
                            @endif
                        </div>
                    @endif
                </form>

                <!-- Cover Selector -->
                @if ($canEdit)
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-700 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Card Cover') }}</h3>
                            @if ($cover_type !== 'none')
                                <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-[11px]">
                                    <button type="button"
                                        wire:click="setCover('{{ $cover_type }}', {{ $cover_value !== null ? "'" . $cover_value . "'" : 'null' }}, 'header')"
                                        class="rounded-md px-2 py-0.5 font-medium {{ $cover_size === 'header' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500' }}">
                                        {{ __('Header') }}
                                    </button>
                                    <button type="button"
                                        wire:click="setCover('{{ $cover_type }}', {{ $cover_value !== null ? "'" . $cover_value . "'" : 'null' }}, 'full')"
                                        class="rounded-md px-2 py-0.5 font-medium {{ $cover_size === 'full' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500' }}">
                                        {{ __('Full Cover') }}
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="setCover('none')"
                                class="rounded-lg border px-2.5 py-1 text-xs font-medium {{ $cover_type === 'none' ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'border-slate-200 dark:border-slate-700 text-slate-500' }}">
                                {{ __('None') }}
                            </button>
                            @foreach ($labelColors as $colorOption)
                                <button type="button" wire:click="setCover('color', '{{ $colorOption->value }}')"
                                    title="{{ $colorOption->label() }}"
                                    class="size-6 rounded-full {{ $colorOption->swatchClasses() }} ring-offset-2 dark:ring-offset-slate-900 transition {{ $cover_type === 'color' && $cover_value === $colorOption->value ? 'ring-2 ring-indigo-500 scale-110' : 'opacity-80 hover:opacity-100' }}">
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Assignees -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-700 space-y-2.5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Assignees') }}</h3>

                    <div class="flex flex-wrap gap-2">
                        @foreach ($boardMembers as $member)
                            @php
                                $isAssigned = in_array($member->id, $assignedUserIds, true);
                            @endphp
                            @if ($canEdit)
                                <button type="button" wire:click="toggleAssignee({{ $member->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium border transition {{ $isAssigned ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-slate-400' }}"
                                    dir="auto">
                                    <span class="size-4 rounded-full bg-indigo-600 text-[10px] font-bold text-white flex items-center justify-center">
                                        {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                                    </span>
                                    <span>{{ $member->name }}</span>
                                    @if ($isAssigned)
                                        <span>&#10003;</span>
                                    @endif
                                </button>
                            @elseif ($isAssigned)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/70 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300" dir="auto">
                                    {{ $member->name }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                </div>

                <!-- Labels -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-700 space-y-3">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Labels') }}</h3>

                    <div class="flex flex-wrap gap-2">
                        @forelse ($boardLabels as $label)
                            @php
                                $isAttached = in_array($label->id, $attachedLabelIds, true);
                            @endphp
                            @if ($canEdit)
                                <button type="button" wire:click="toggleLabel({{ $label->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium transition {{ $label->colorEnum()->pillClasses() }} {{ $isAttached ? 'ring-2 ring-indigo-500 ring-offset-1 dark:ring-offset-slate-900' : 'opacity-65 hover:opacity-100' }}"
                                    dir="auto">
                                    <span>{{ $label->name }}</span>
                                    @if ($isAttached)
                                        <span>&#10003;</span>
                                    @endif
                                </button>
                            @elseif ($isAttached)
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $label->colorEnum()->pillClasses() }}" dir="auto">
                                    {{ $label->name }}
                                </span>
                            @endif
                        @empty
                            <p class="text-xs text-slate-400 dark:text-slate-500">{{ __('No labels created for this board yet.') }}</p>
                        @endforelse
                    </div>

                    @if ($canEdit)
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <x-text-input wire:model="newLabelName" wire:keydown.enter.prevent="createLabel"
                                placeholder="{{ __('Create new label...') }}" dir="auto" class="flex-1 min-w-[140px] py-1.5 text-xs" />
                            <div class="w-28">
                                <x-select wire:model="newLabelColor" class="py-1.5 text-xs">
                                    @foreach ($labelColors as $colorOption)
                                        <option value="{{ $colorOption->value }}">{{ $colorOption->label() }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            <x-secondary-button type="button" wire:click="createLabel" class="py-1.5">{{ __('Add Label') }}</x-secondary-button>
                        </div>
                        <x-input-error :messages="$errors->get('newLabelName')" class="mt-1" />
                    @endif
                </div>

                <!-- Custom Fields -->
                @if ($customFields->isNotEmpty())
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-700 space-y-3">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Custom Fields') }}</h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($customFields as $field)
                                @php
                                    $fieldVal = $customFieldValues[$field->id] ?? '';
                                @endphp
                                <div wire:key="card-cf-{{ $field->id }}">
                                    <x-input-label :value="$field->name" />
                                    @if ($field->type === 'checkbox')
                                        <label class="mt-1.5 inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox"
                                                @disabled(! $canEdit)
                                                @checked(filter_var($fieldVal, FILTER_VALIDATE_BOOLEAN))
                                                wire:change="saveCustomField({{ $field->id }}, $event.target.checked ? '1' : '0')"
                                                class="size-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                            <span>{{ __('Checked') }}</span>
                                        </label>
                                    @elseif ($field->type === 'dropdown')
                                        <x-select :disabled="! $canEdit" class="mt-1 py-1.5 text-xs"
                                            wire:change="saveCustomField({{ $field->id }}, $event.target.value)">
                                            <option value="">{{ __('— Select —') }}</option>
                                            @foreach ($field->options ?? [] as $opt)
                                                <option value="{{ $opt }}" @selected($fieldVal === $opt)>{{ $opt }}</option>
                                            @endforeach
                                        </x-select>
                                    @else
                                        <x-text-input
                                            type="{{ match ($field->type) { 'number' => 'number', 'date' => 'date', default => 'text' } }}"
                                            step="{{ $field->type === 'number' ? 'any' : '' }}"
                                            :disabled="! $canEdit"
                                            wire:model="customFieldValues.{{ $field->id }}"
                                            wire:change="saveCustomField({{ $field->id }}, $event.target.value)"
                                            class="w-full mt-1 py-1.5 text-xs"
                                        />
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Copy or Move Card Across Boards -->
                @if ($canEdit && $accessibleBoards->isNotEmpty())
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-700 space-y-3" x-data="{ openMove: false }">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Copy or Move Card') }}</h3>
                            <button type="button" x-on:click="openMove = !openMove" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                <span x-show="!openMove">{{ __('Configure') }} &darr;</span>
                                <span x-show="openMove" x-cloak>{{ __('Hide') }} &uarr;</span>
                            </button>
                        </div>

                        <div x-show="openMove" x-cloak class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 p-3 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <x-input-label :value="__('Target Board')" />
                                    <x-select wire:model.live="targetBoardId" class="mt-1 py-1.5 text-xs">
                                        @foreach ($accessibleBoards as $accBoard)
                                            <option value="{{ $accBoard->id }}">{{ $accBoard->title }}</option>
                                        @endforeach
                                    </x-select>
                                </div>
                                <div>
                                    <x-input-label :value="__('Target List')" />
                                    <x-select wire:model="targetColumnId" class="mt-1 py-1.5 text-xs">
                                        @foreach ($targetColumns as $tCol)
                                            <option value="{{ $tCol->id }}">{{ $tCol->title }}</option>
                                        @endforeach
                                    </x-select>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600 dark:text-slate-300">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" wire:model="copyKeepChecklists" class="rounded border-slate-300 dark:border-slate-600 text-indigo-600" />
                                    <span>{{ __('Keep checklists') }}</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" wire:model="copyKeepLabels" class="rounded border-slate-300 dark:border-slate-600 text-indigo-600" />
                                    <span>{{ __('Keep labels') }}</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" wire:model="copyKeepAssignees" class="rounded border-slate-300 dark:border-slate-600 text-indigo-600" />
                                    <span>{{ __('Keep assignees') }}</span>
                                </label>
                            </div>

                            <div class="flex items-center gap-2">
                                <x-secondary-button type="button" wire:click="copyCardToTarget" class="py-1.5">{{ __('Copy Here') }}</x-secondary-button>
                                <x-primary-button type="button" wire:click="moveCardToTarget" class="py-1.5">{{ __('Move Here') }}</x-primary-button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @elseif ($activeTab === 'checklists')
            <div class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        {{ __('Checklists') }} ({{ $doneChecklistItems }}/{{ $totalChecklistItems }})
                    </h3>
                    <button type="button" wire:click="$toggle('hideCompleted')"
                        class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                        {{ $hideCompleted ? __('Show completed items') : __('Hide completed items') }}
                    </button>
                </div>

                @if ($canEdit)
                    <form wire:submit="addChecklist" class="flex items-center gap-2">
                        <x-text-input wire:model="newChecklistTitle" placeholder="{{ __('New checklist title (e.g. QA Review)...') }}" dir="auto" class="flex-1 py-1.5 text-xs" />
                        <x-secondary-button class="py-1.5">{{ __('Add Checklist') }}</x-secondary-button>
                    </form>
                    <x-input-error :messages="$errors->get('newChecklistTitle')" />
                @endif

                @foreach ($checklists as $checklist)
                    @php
                        $clTotal = $checklist->items->count();
                        $clDone = $checklist->items->where('is_completed', true)->count();
                        $clPercent = $clTotal > 0 ? (int) round(($clDone / $clTotal) * 100) : 0;
                        $visibleItems = $hideCompleted ? $checklist->items->where('is_completed', false) : $checklist->items;
                    @endphp
                    <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5 space-y-3" wire:key="checklist-{{ $checklist->id }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <h4 class="text-sm font-semibold text-slate-900 dark:text-white truncate" dir="auto">{{ $checklist->title }}</h4>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $clDone }}/{{ $clTotal }} ({{ $clPercent }}%)</span>
                            </div>
                            @if ($canEdit)
                                <button type="button" wire:click="deleteChecklist({{ $checklist->id }})" class="text-xs text-rose-500 hover:underline">
                                    {{ __('Delete') }}
                                </button>
                            @endif
                        </div>

                        @if ($clTotal > 0)
                            <div class="h-1.5 w-full rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                <div class="h-full bg-indigo-600 dark:bg-indigo-400 transition-all duration-200" style="width: {{ $clPercent }}%"></div>
                            </div>
                        @endif

                        <div class="space-y-1.5">
                            @forelse ($visibleItems as $subtask)
                                <div class="flex items-center justify-between gap-2 rounded-lg bg-white dark:bg-slate-900/70 px-3 py-2 border border-slate-100 dark:border-slate-700/60" wire:key="subtask-{{ $subtask->id }}">
                                    <label class="flex items-center gap-2.5 flex-1 min-w-0 cursor-pointer">
                                        <input type="checkbox"
                                            @if ($canEdit) wire:click="toggleSubtask({{ $subtask->id }})" @endif
                                            @disabled(! $canEdit)
                                            @checked($subtask->is_completed)
                                            class="size-4 rounded border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-indigo-600 focus:ring-indigo-500 shrink-0" />
                                        <span dir="auto" class="text-sm truncate {{ $subtask->is_completed ? 'line-through text-slate-400 dark:text-slate-500' : 'text-slate-800 dark:text-slate-100' }}">
                                            {{ $subtask->title }}
                                        </span>
                                    </label>

                                    @if ($canEdit)
                                        <div class="flex items-center gap-2 shrink-0">
                                            <button type="button" wire:click="convertSubtaskToCard({{ $subtask->id }})"
                                                title="{{ __('Convert item to card') }}"
                                                class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                &rarr; {{ __('Card') }}
                                            </button>
                                            <button type="button" wire:click="deleteSubtask({{ $subtask->id }})" title="{{ __('Delete item') }}"
                                                class="text-slate-400 hover:text-rose-500 transition">
                                                &times;
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-slate-400 dark:text-slate-500 italic">{{ __('No items to display.') }}</p>
                            @endforelse
                        </div>

                        @if ($canEdit)
                            <form wire:submit="addSubtask({{ $checklist->id }})" class="flex items-center gap-2">
                                <x-text-input wire:model="newChecklistItemTitles.{{ $checklist->id }}"
                                    placeholder="{{ __('Add item to :name...', ['name' => $checklist->title]) }}" dir="auto" class="flex-1 py-1.5 text-xs" />
                                <x-secondary-button class="py-1.5">{{ __('Add') }}</x-secondary-button>
                            </form>
                            <x-input-error :messages="$errors->get('newChecklistItemTitles.' . $checklist->id)" />
                        @endif
                    </div>
                @endforeach

                @if ($orphanItems->isNotEmpty())
                    <div class="space-y-1.5">
                        @foreach ($orphanItems as $subtask)
                            <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 dark:bg-slate-800/70 px-3 py-2" wire:key="orphan-{{ $subtask->id }}">
                                <label class="flex items-center gap-2.5 flex-1 min-w-0 cursor-pointer">
                                    <input type="checkbox"
                                        @if ($canEdit) wire:click="toggleSubtask({{ $subtask->id }})" @endif
                                        @disabled(! $canEdit)
                                        @checked($subtask->is_completed)
                                        class="size-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 shrink-0" />
                                    <span dir="auto" class="text-sm truncate {{ $subtask->is_completed ? 'line-through text-slate-400' : 'text-slate-800 dark:text-slate-100' }}">
                                        {{ $subtask->title }}
                                    </span>
                                </label>
                                @if ($canEdit)
                                    <button type="button" wire:click="convertSubtaskToCard({{ $subtask->id }})" class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400 hover:underline">&rarr; {{ __('Card') }}</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($checklists->isEmpty() && $canEdit)
                    <div class="flex items-center gap-2 pt-2">
                        <x-text-input wire:model="newSubtaskTitle" wire:keydown.enter.prevent="addSubtask"
                            placeholder="{{ __('Quick add first checklist item...') }}" dir="auto" class="flex-1 py-1.5 text-xs" />
                        <x-secondary-button type="button" wire:click="addSubtask" class="py-1.5">{{ __('Quick Add') }}</x-secondary-button>
                    </div>
                    <x-input-error :messages="$errors->get('newSubtaskTitle')" />
                @endif
            </div>
        @elseif ($activeTab === 'attachments')
            <div class="space-y-5">
                @if ($canEdit)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                        <form wire:submit="uploadAttachment" class="space-y-2">
                            <x-input-label :value="__('Upload File (max 10 MB)')" />
                            <input type="file" wire:model="uploadFile"
                                class="block w-full text-xs text-slate-600 dark:text-slate-300 file:me-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 dark:file:bg-indigo-950/60 dark:file:text-indigo-300" />
                            <x-input-error :messages="$errors->get('uploadFile')" />
                            <x-secondary-button wire:loading.attr="disabled">{{ __('Upload File') }}</x-secondary-button>
                        </form>

                        <form wire:submit="addLinkAttachment" class="space-y-2">
                            <x-input-label :value="__('Attach Link')" />
                            <x-text-input wire:model="linkUrl" dir="ltr" placeholder="https://..." class="w-full py-1.5 text-xs" />
                            <x-text-input wire:model="linkName" placeholder="{{ __('Display title (optional)') }}" dir="auto" class="w-full py-1.5 text-xs" />
                            <x-input-error :messages="$errors->get('linkUrl')" />
                            <x-secondary-button>{{ __('Attach Link') }}</x-secondary-button>
                        </form>
                    </div>
                @endif

                <div class="space-y-2 max-h-72 overflow-y-auto kanban-scroll">
                    @forelse ($attachments as $attachment)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/70 p-2.5" wire:key="att-{{ $attachment->id }}">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($attachment->isImage())
                                    <img src="{{ $attachment->serveUrl() }}" alt="{{ $attachment->name }}" class="size-12 rounded-lg object-cover shrink-0 border border-slate-200 dark:border-slate-700" />
                                @else
                                    <span class="size-10 rounded-lg bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-xs font-bold text-slate-500 dark:text-slate-300 shrink-0 uppercase">
                                        {{ $attachment->type === 'link' ? 'URL' : 'FILE' }}
                                    </span>
                                @endif

                                <div class="min-w-0">
                                    <a href="{{ $attachment->serveUrl() }}" target="_blank" rel="noopener noreferrer"
                                        class="block text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline truncate" dir="auto">
                                        {{ $attachment->name }}
                                    </a>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500">
                                        {{ $attachment->size ? number_format($attachment->size / 1024, 1) . ' KB' : __('External link') }}
                                    </p>
                                </div>
                            </div>

                            @if ($canEdit)
                                <div class="flex items-center gap-2 shrink-0">
                                    @if ($attachment->isImage())
                                        <button type="button" wire:click="makeAttachmentCover({{ $attachment->id }})"
                                            class="rounded-lg border border-slate-200 dark:border-slate-700 px-2 py-1 text-[11px] font-medium text-slate-600 dark:text-slate-300 hover:border-indigo-400">
                                            {{ __('Make Cover') }}
                                        </button>
                                    @endif
                                    <button type="button" wire:click="deleteAttachment({{ $attachment->id }})"
                                        class="text-xs text-rose-500 hover:underline">
                                        {{ __('Remove') }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-6">{{ __('No attachments yet.') }}</p>
                    @endforelse
                </div>
            </div>
        @elseif ($activeTab === 'comments')
            <div class="space-y-4">
                @if ($canUseAi && $comments->isNotEmpty())
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-indigo-200 dark:border-indigo-800/80 bg-indigo-50/60 dark:bg-indigo-950/30 px-3.5 py-2.5">
                        <span class="text-xs font-medium text-indigo-800 dark:text-indigo-200">{{ __('Need a quick catch-up on this thread?') }}</span>
                        <button type="button" wire:click="aiSummarizeComments" wire:loading.attr="disabled"
                            class="rounded-lg bg-indigo-600 hover:bg-indigo-500 px-3 py-1 text-xs font-semibold text-white shrink-0 transition disabled:opacity-50">
                            ✨ {{ __('Summarize Thread') }}
                        </button>
                    </div>
                @endif

                @if ($aiCommentSummary)
                    <div class="rounded-xl border border-indigo-200 dark:border-indigo-800 bg-white dark:bg-slate-900 p-3.5 space-y-2 text-xs shadow-sm" dir="auto">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-indigo-600 dark:text-indigo-400">✨ {{ __('AI Thread Summary') }}</span>
                            <button type="button" wire:click="$set('aiCommentSummary', null)" class="text-slate-400 hover:text-slate-600">×</button>
                        </div>
                        <p class="text-slate-700 dark:text-slate-200">{{ $aiCommentSummary['summary'] ?? '' }}</p>
                        @if (! empty($aiCommentSummary['decisions']))
                            <div>
                                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ __('Decisions:') }}</p>
                                <ul class="list-disc ps-4 text-slate-600 dark:text-slate-300 space-y-0.5">
                                    @foreach ($aiCommentSummary['decisions'] as $dec)
                                        <li>{{ $dec }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if (! empty($aiCommentSummary['action_items']))
                            <div>
                                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ __('Action Items:') }}</p>
                                <ul class="list-disc ps-4 text-slate-600 dark:text-slate-300 space-y-0.5">
                                    @foreach ($aiCommentSummary['action_items'] as $act)
                                        <li>{{ $act }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif

                <form wire:submit="addComment" class="space-y-2.5">
                    <x-textarea wire:model="newCommentBody" rows="3" dir="auto" class="w-full"
                        placeholder="{{ __('Write a comment (Markdown supported, use @Name to mention teammates)...') }}" />
                    <x-input-error :messages="$errors->get('newCommentBody')" />
                    <div class="flex justify-end">
                        <x-primary-button>{{ __('Post Comment') }}</x-primary-button>
                    </div>
                </form>

                <div class="max-h-72 overflow-y-auto kanban-scroll space-y-3 pt-2 border-t border-slate-200 dark:border-slate-700">
                    @forelse ($comments as $comment)
                        @php
                            $reactionGroups = $comment->reactions->groupBy('emoji');
                        @endphp
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 p-3 space-y-2" wire:key="comment-{{ $comment->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="size-6 rounded-full bg-indigo-600 text-[11px] font-bold text-white flex items-center justify-center">
                                        {{ mb_strtoupper(mb_substr($comment->user?->name ?? 'U', 0, 1)) }}
                                    </span>
                                    <span class="text-xs font-semibold text-slate-900 dark:text-white">{{ $comment->user?->name }}</span>
                                    <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>

                                @if ($comment->user_id === auth()->id() || $board->owner_id === auth()->id())
                                    <button type="button" wire:click="deleteComment({{ $comment->id }})"
                                        class="text-xs text-rose-500 hover:underline">
                                        {{ __('Delete') }}
                                    </button>
                                @endif
                            </div>

                            <div class="card-markdown ps-8" dir="auto">
                                {!! $comment->renderedBody() !!}
                            </div>

                            <!-- Emoji Reactions -->
                            <div class="ps-8 flex flex-wrap items-center gap-1.5">
                                @foreach (['👍', '🎉', '❤️', '👀', '🚀'] as $emoji)
                                    @php
                                        $group = $reactionGroups->get($emoji, collect());
                                        $reactedByMe = $group->contains('user_id', auth()->id());
                                    @endphp
                                    <button type="button" wire:click="toggleReaction({{ $comment->id }}, '{{ $emoji }}')"
                                        class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] transition {{ $reactedByMe ? 'border-indigo-400 bg-indigo-50 text-indigo-700 dark:border-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'border-slate-200 dark:border-slate-700 text-slate-500 hover:bg-white dark:hover:bg-slate-800' }}">
                                        <span>{{ $emoji }}</span>
                                        @if ($group->isNotEmpty())
                                            <span class="font-semibold">{{ $group->count() }}</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-6">{{ __('No comments yet.') }}</p>
                    @endforelse
                </div>
            </div>
        @else
            <div class="max-h-80 overflow-y-auto kanban-scroll divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($activities as $activity)
                    <div class="py-2.5 flex items-start gap-2.5" wire:key="card-activity-{{ $activity->id }}">
                        <span class="size-6 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-semibold flex items-center justify-center shrink-0">
                            {{ mb_strtoupper(mb_substr($activity->user?->name ?? 'S', 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-slate-800 dark:text-slate-100" dir="auto">{{ $activity->description }}</p>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $activity->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-6">{{ __('No card activity logged yet.') }}</p>
                @endforelse
            </div>
        @endif
    </div>
</x-modal-wrapper>
