<x-modal-wrapper :title="__('Board Settings & Labels')">
    <div class="space-y-5">
        <!-- Settings Tabs -->
        <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 dark:border-slate-700 -mt-1">
            @foreach ([
                'general' => __('General'),
                'labels' => __('Labels'),
                'fields' => __('Custom Fields'),
                'automation' => __('Automation'),
                'export' => __('Export & Share'),
            ] as $tabKey => $tabLabel)
                <button type="button" wire:click="$set('activeTab', '{{ $tabKey }}')"
                    class="px-3 py-2 text-xs font-semibold border-b-2 transition {{ $activeTab === $tabKey ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>

        @if ($activeTab === 'general')
            <div class="space-y-6">
                <form wire:submit="saveBoard" class="space-y-4">
                    <div>
                        <x-input-label for="settings-title" :value="__('Board Title')" />
                        <x-text-input id="settings-title" dir="auto" class="w-full mt-1" wire:model="title" />
                        <x-input-error :messages="$errors->get('title')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="settings-description" :value="__('Description')" />
                        <x-textarea id="settings-description" rows="2" dir="auto" class="w-full mt-1" wire:model="description" />
                        <x-input-error :messages="$errors->get('description')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="settings-workspace" :value="__('Workspace')" />
                            <x-select id="settings-workspace" wire:model="workspaceId" class="mt-1">
                                <option value="">{{ __('Personal (No Workspace)') }}</option>
                                @foreach ($workspaces as $workspace)
                                    <option value="{{ $workspace->id }}">{{ $workspace->name }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        <div>
                            <x-input-label for="settings-visibility" :value="__('Visibility')" />
                            <x-select id="settings-visibility" wire:model.live="visibility" class="mt-1">
                                @foreach ($visibilities as $visOption)
                                    <option value="{{ $visOption->value }}">{{ $visOption->label() }}</option>
                                @endforeach
                            </x-select>
                            <x-input-error :messages="$errors->get('visibility')" class="mt-1" />
                        </div>
                    </div>

                    @if ($visibility === 'public' || $board->publicUrl())
                        <div class="rounded-xl border border-indigo-200 dark:border-indigo-800/70 bg-indigo-50/70 dark:bg-indigo-950/30 p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-indigo-800 dark:text-indigo-200">{{ __('Public Read-Only Link') }}</span>
                                <button type="button" wire:click="regeneratePublicToken"
                                    class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                    {{ __('Regenerate link') }}
                                </button>
                            </div>
                            @if ($board->publicUrl())
                                <div class="flex items-center gap-2" x-data="{ copied: false }">
                                    <input type="text" readonly dir="ltr" value="{{ $board->publicUrl() }}"
                                        class="flex-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200" />
                                    <button type="button"
                                        x-on:click="navigator.clipboard?.writeText('{{ $board->publicUrl() }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                        class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-3 py-1.5 text-xs font-semibold text-white transition">
                                        <span x-show="!copied">{{ __('Copy') }}</span>
                                        <span x-show="copied" x-cloak>{{ __('Copied!') }}</span>
                                    </button>
                                </div>
                            @else
                                <p class="text-xs text-indigo-700 dark:text-indigo-300">{{ __('Save settings to generate the shareable public link.') }}</p>
                            @endif
                        </div>
                    @endif

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="is_template"
                            class="size-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                        <span>{{ __('Mark this board as a reusable Board Template') }}</span>
                    </label>

                    <div>
                        <x-input-label :value="__('Theme')" />
                        <div class="mt-2 flex flex-wrap gap-2.5">
                            @foreach ($themes as $themeOption)
                                <label class="cursor-pointer" title="{{ $themeOption->label() }}">
                                    <input type="radio" class="sr-only" wire:model.live="theme" value="{{ $themeOption->value }}" />
                                    <span class="flex size-8 items-center justify-center rounded-full {{ $themeOption->swatchClasses() }} ring-offset-2 dark:ring-offset-slate-900 transition {{ $theme === $themeOption->value ? 'ring-2 ring-indigo-500 scale-110' : 'opacity-75 hover:opacity-100' }}">
                                        @if ($theme === $themeOption->value)
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-4 text-white">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('theme')" class="mt-1" />
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button>{{ __('Save Settings') }}</x-primary-button>
                    </div>
                </form>

                <!-- Danger Zone -->
                <div class="pt-5 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-rose-600 dark:text-rose-400">{{ __('Delete Board') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Permanently removes this board, columns, and cards.') }}</p>
                    </div>

                    @if (! $confirmingDelete)
                        <button type="button" wire:click="$set('confirmingDelete', true)"
                            class="rounded-lg border border-rose-300 dark:border-rose-800 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition">
                            {{ __('Delete Board') }}
                        </button>
                    @else
                        <div class="flex items-center gap-2">
                            <x-danger-button type="button" wire:click="deleteBoard">{{ __('Confirm Delete') }}</x-danger-button>
                            <x-secondary-button wire:click="$set('confirmingDelete', false)">{{ __('Cancel') }}</x-secondary-button>
                        </div>
                    @endif
                </div>
            </div>
        @elseif ($activeTab === 'labels')
            <div class="space-y-4">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Board Labels') }}</h3>

                @if ($labels->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($labels as $label)
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ $label->colorEnum()->pillClasses() }}" dir="auto">
                                <span>{{ $label->name }}</span>
                                <button type="button" wire:click="deleteLabel({{ $label->id }})" title="{{ __('Delete label') }}" class="opacity-70 hover:opacity-100">
                                    &times;
                                </button>
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('No labels on this board yet.') }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
                    <x-text-input wire:model="newLabelName" placeholder="{{ __('New label name...') }}" dir="auto" class="flex-1 min-w-[140px]" />
                    <div class="w-28">
                        <x-select wire:model="newLabelColor">
                            @foreach ($labelColors as $colorOption)
                                <option value="{{ $colorOption->value }}">{{ $colorOption->label() }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <x-secondary-button type="button" wire:click="createLabel">{{ __('Add Label') }}</x-secondary-button>
                </div>
                <x-input-error :messages="$errors->get('newLabelName')" class="mt-1" />
            </div>
        @elseif ($activeTab === 'fields')
            <div class="space-y-5">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Custom Fields') }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Add structured metadata like story points, client name, or status.') }}</p>
                </div>

                @if ($customFields->isNotEmpty())
                    <div class="space-y-2">
                        @foreach ($customFields as $field)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-3 py-2.5" wire:key="cf-{{ $field->id }}">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium text-slate-900 dark:text-white" dir="auto">{{ $field->name }}</span>
                                        <span class="rounded-md bg-slate-200 dark:bg-slate-700 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-slate-600 dark:text-slate-300">
                                            {{ $field->typeEnum()->label() }}
                                        </span>
                                    </div>
                                    @if ($field->type === 'dropdown' && ! empty($field->options))
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                            {{ __('Options:') }} {{ implode(', ', $field->options) }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" wire:click="toggleCustomFieldCardVisibility({{ $field->id }})"
                                        class="rounded-lg px-2 py-1 text-[11px] font-medium border transition {{ $field->show_on_card ? 'border-indigo-300 bg-indigo-50 text-indigo-700 dark:border-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'border-slate-200 dark:border-slate-700 text-slate-500' }}">
                                        {{ $field->show_on_card ? __('Shown on card') : __('Hidden on card') }}
                                    </button>
                                    <button type="button" wire:click="deleteCustomField({{ $field->id }})"
                                        class="text-xs text-rose-600 dark:text-rose-400 hover:underline">
                                        {{ __('Remove') }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('No custom fields defined on this board yet.') }}</p>
                @endif

                <form wire:submit="createCustomField" class="space-y-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Add Custom Field') }}</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="cf-name" :value="__('Field Name')" />
                            <x-text-input id="cf-name" wire:model="newFieldName" placeholder="{{ __('e.g. Story Points') }}" dir="auto" class="w-full mt-1" />
                            <x-input-error :messages="$errors->get('newFieldName')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="cf-type" :value="__('Type')" />
                            <x-select id="cf-type" wire:model.live="newFieldType" class="mt-1">
                                @foreach ($fieldTypes as $fieldType)
                                    <option value="{{ $fieldType->value }}">{{ $fieldType->label() }}</option>
                                @endforeach
                            </x-select>
                        </div>
                    </div>

                    @if ($newFieldType === 'dropdown')
                        <div>
                            <x-input-label for="cf-options" :value="__('Dropdown Options (comma-separated)')" />
                            <x-text-input id="cf-options" wire:model="newFieldOptions" placeholder="{{ __('Small, Medium, Large') }}" dir="auto" class="w-full mt-1" />
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="newFieldShowOnCard"
                                class="size-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                            <span>{{ __('Show badge on board cards') }}</span>
                        </label>
                        <x-primary-button>{{ __('Add Custom Field') }}</x-primary-button>
                    </div>
                </form>
            </div>
        @elseif ($activeTab === 'automation')
            <div class="space-y-5">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Board Automations & Card Buttons') }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Automate repetitive actions when cards change or run them with one click.') }}</p>
                </div>

                @if ($automations->isNotEmpty())
                    <div class="space-y-2 max-h-56 overflow-y-auto kanban-scroll">
                        @foreach ($automations as $rule)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-3 py-2.5" wire:key="rule-{{ $rule->id }}">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-900 dark:text-white" dir="auto">{{ $rule->name }}</span>
                                        @if ($rule->is_card_button)
                                            <span class="rounded-md bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 px-1.5 py-0.5 text-[10px] font-semibold">{{ __('Card Button') }}</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                        {{ $rule->is_card_button ? __('Manual Card Button') : ($triggerLabels[$rule->trigger_type] ?? $rule->trigger_type) }}
                                        &rarr;
                                        {{ $actionLabels[$rule->action_type] ?? $rule->action_type }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" wire:click="toggleAutomation({{ $rule->id }})"
                                        class="rounded-lg px-2 py-1 text-[11px] font-semibold transition {{ $rule->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-400' }}">
                                        {{ $rule->is_active ? __('Active') : __('Paused') }}
                                    </button>
                                    <button type="button" wire:click="deleteAutomation({{ $rule->id }})"
                                        class="text-xs text-rose-600 dark:text-rose-400 hover:underline">
                                        {{ __('Delete') }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('No automation rules configured yet.') }}</p>
                @endif

                @if ($canUseAi)
                    <div class="rounded-xl border border-indigo-200 dark:border-indigo-800/80 bg-indigo-50/60 dark:bg-indigo-950/30 p-3.5 space-y-2">
                        <p class="text-xs font-bold text-indigo-800 dark:text-indigo-200">✨ {{ __('AI Automation Builder') }}</p>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <x-text-input wire:model="aiRulePrompt" dir="auto" class="flex-1 text-xs"
                                placeholder="{{ __('Describe a rule in plain language (e.g. When moved to Done, mark complete)...') }}" />
                            <button type="button" wire:click="generateAutomationFromText" wire:loading.attr="disabled"
                                class="rounded-lg bg-indigo-600 hover:bg-indigo-500 px-3 py-1.5 text-xs font-semibold text-white shrink-0 transition disabled:opacity-50">
                                ✨ {{ __('Generate Rule with AI') }}
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('aiRulePrompt')" />
                    </div>
                @endif

                <form wire:submit="createAutomation" class="space-y-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('New Rule or Card Button') }}</h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <div>
                            <x-input-label for="rule-name" :value="__('Name')" />
                            <x-text-input id="rule-name" wire:model="newRuleName" placeholder="{{ __('e.g. Auto-complete in Done') }}" dir="auto" class="w-full mt-1" />
                            <x-input-error :messages="$errors->get('newRuleName')" class="mt-1" />
                        </div>

                        <label class="inline-flex items-center gap-2 pb-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model.live="newRuleIsCardButton"
                                class="size-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                            <span>{{ __('1-Click Card Button (manual)') }}</span>
                        </label>
                    </div>

                    @if (! $newRuleIsCardButton)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="rule-trigger" :value="__('When (Trigger)')" />
                                <x-select id="rule-trigger" wire:model.live="newRuleTriggerType" class="mt-1">
                                    @foreach ($triggerLabels as $tKey => $tLabel)
                                        <option value="{{ $tKey }}">{{ $tLabel }}</option>
                                    @endforeach
                                </x-select>
                            </div>

                            @if (in_array($newRuleTriggerType, ['card_moved_to_column', 'card_created_in_column'], true))
                                <div>
                                    <x-input-label for="rule-trigger-col" :value="__('Target Column')" />
                                    <x-select id="rule-trigger-col" wire:model="newRuleTriggerColumnId" class="mt-1">
                                        <option value="">{{ __('Select column...') }}</option>
                                        @foreach ($boardColumns as $col)
                                            <option value="{{ $col->id }}">{{ $col->title }}</option>
                                        @endforeach
                                    </x-select>
                                </div>
                            @elseif ($newRuleTriggerType === 'label_added')
                                <div>
                                    <x-input-label for="rule-trigger-label" :value="__('Target Label')" />
                                    <x-select id="rule-trigger-label" wire:model="newRuleTriggerLabelId" class="mt-1">
                                        <option value="">{{ __('Select label...') }}</option>
                                        @foreach ($labels as $lbl)
                                            <option value="{{ $lbl->id }}">{{ $lbl->name }}</option>
                                        @endforeach
                                    </x-select>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="rule-action" :value="__('Then (Action)')" />
                            <x-select id="rule-action" wire:model.live="newRuleActionType" class="mt-1">
                                @foreach ($actionLabels as $aKey => $aLabel)
                                    <option value="{{ $aKey }}">{{ $aLabel }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        @if ($newRuleActionType === 'move_to_column')
                            <div>
                                <x-input-label for="rule-action-col" :value="__('Destination Column')" />
                                <x-select id="rule-action-col" wire:model="newRuleActionColumnId" class="mt-1">
                                    <option value="">{{ __('Select column...') }}</option>
                                    @foreach ($boardColumns as $col)
                                        <option value="{{ $col->id }}">{{ $col->title }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                        @elseif ($newRuleActionType === 'set_priority')
                            <div>
                                <x-input-label for="rule-action-prio" :value="__('Priority')" />
                                <x-select id="rule-action-prio" wire:model="newRuleActionPriority" class="mt-1">
                                    @foreach (\App\Enums\CardPriority::cases() as $prioCase)
                                        <option value="{{ $prioCase->value }}">{{ $prioCase->label() }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                        @elseif ($newRuleActionType === 'add_label')
                            <div>
                                <x-input-label for="rule-action-label" :value="__('Label')" />
                                <x-select id="rule-action-label" wire:model="newRuleActionLabelId" class="mt-1">
                                    <option value="">{{ __('Select label...') }}</option>
                                    @foreach ($labels as $lbl)
                                        <option value="{{ $lbl->id }}">{{ $lbl->name }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                        @elseif ($newRuleActionType === 'assign_member')
                            <div>
                                <x-input-label for="rule-action-user" :value="__('Member')" />
                                <x-select id="rule-action-user" wire:model="newRuleActionUserId" class="mt-1">
                                    <option value="">{{ __('Select member...') }}</option>
                                    @foreach ($boardMembers as $member)
                                        <option value="{{ $member->id }}">{{ $member->name }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                        @elseif ($newRuleActionType === 'add_comment')
                            <div>
                                <x-input-label for="rule-action-comment" :value="__('Comment Text')" />
                                <x-text-input id="rule-action-comment" wire:model="newRuleActionComment" placeholder="{{ __('Comment to post...') }}" dir="auto" class="w-full mt-1" />
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button>{{ __('Save Automation') }}</x-primary-button>
                    </div>
                </form>
            </div>
        @else
            <div class="space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Export Board Data') }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Download a portable backup of lists, cards, labels, checklists, and comments.') }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <a href="{{ route('boards.export.json', $board) }}"
                        class="flex items-center justify-between rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 px-4 py-3 hover:border-indigo-400 transition">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Export JSON') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Full TreoThings backup') }}</p>
                        </div>
                        <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">{{ __('Download') }} &darr;</span>
                    </a>

                    <a href="{{ route('boards.export.csv', $board) }}"
                        class="flex items-center justify-between rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 px-4 py-3 hover:border-indigo-400 transition">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Export CSV') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Spreadsheet-compatible cards') }}</p>
                        </div>
                        <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">{{ __('Download') }} &darr;</span>
                    </a>
                </div>
            </div>
        @endif
    </div>
</x-modal-wrapper>
