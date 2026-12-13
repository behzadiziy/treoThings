<x-modal-wrapper :title="__('Create Board')">
    <div class="space-y-5">
        <!-- Mode Switcher Tabs -->
        <div class="flex items-center gap-1 border-b border-slate-200 dark:border-slate-700 -mt-1">
            <button type="button" wire:click="$set('mode', 'blank')"
                class="px-3 py-2 text-xs font-semibold border-b-2 transition {{ $mode === 'blank' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 dark:text-slate-400' }}">
                {{ __('Blank Board') }}
            </button>
            <button type="button" wire:click="$set('mode', 'template')"
                class="px-3 py-2 text-xs font-semibold border-b-2 transition {{ $mode === 'template' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 dark:text-slate-400' }}">
                {{ __('From Template') }}
            </button>
            <button type="button" wire:click="$set('mode', 'import')"
                class="px-3 py-2 text-xs font-semibold border-b-2 transition {{ $mode === 'import' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 dark:text-slate-400' }}">
                {{ __('Import Trello JSON') }}
            </button>
        </div>

        <form wire:submit="createBoard" class="space-y-4">
            @if ($workspaces->isNotEmpty())
                <div>
                    <x-input-label for="board-workspace" :value="__('Workspace (optional)')" />
                    <x-select id="board-workspace" wire:model="workspaceId" class="mt-1">
                        <option value="">{{ __('Personal (No Workspace)') }}</option>
                        @foreach ($workspaces as $ws)
                            <option value="{{ $ws->id }}">{{ $ws->name }}</option>
                        @endforeach
                    </x-select>
                </div>
            @endif

            @if ($mode === 'blank')
                <div>
                    <x-input-label for="board-title" :value="__('Board Title')" />
                    <x-text-input id="board-title" placeholder="{{ __('e.g. Product Roadmap') }}" dir="auto" class="w-full mt-1" autofocus
                        wire:model="createBoardForm.title" />
                    <x-input-error :messages="$errors->get('createBoardForm.title')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="board-description" :value="__('Description (optional)')" />
                    <x-textarea id="board-description" rows="2" placeholder="{{ __('What is this board for?') }}" dir="auto" class="w-full mt-1"
                        wire:model="createBoardForm.description" />
                    <x-input-error :messages="$errors->get('createBoardForm.description')" class="mt-1" />
                </div>

                <div>
                    <x-input-label :value="__('Board Theme')" />
                    <div class="mt-2 flex flex-wrap gap-2.5">
                        @foreach ($themes as $themeOption)
                            <label class="cursor-pointer" title="{{ $themeOption->label() }}">
                                <input type="radio" class="sr-only" wire:model.live="createBoardForm.theme" value="{{ $themeOption->value }}" />
                                <span class="flex size-8 items-center justify-center rounded-full {{ $themeOption->swatchClasses() }} ring-offset-2 dark:ring-offset-slate-900 transition {{ $createBoardForm->theme === $themeOption->value ? 'ring-2 ring-indigo-500 scale-110' : 'opacity-75 hover:opacity-100' }}">
                                    @if ($createBoardForm->theme === $themeOption->value)
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-4 text-white">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('createBoardForm.theme')" class="mt-1" />
                </div>
            @elseif ($mode === 'template')
                <div>
                    <x-input-label for="template-select" :value="__('Choose Template')" />
                    <x-select id="template-select" wire:model.live="selectedTemplate" class="mt-1">
                        <optgroup label="{{ __('Starter Templates') }}">
                            @foreach ($starterTemplates as $slug => $tpl)
                                <option value="starter:{{ $slug }}">{{ __($tpl['name']) }}</option>
                            @endforeach
                        </optgroup>
                        @if ($boardTemplates->isNotEmpty())
                            <optgroup label="{{ __('Your Saved Templates') }}">
                                @foreach ($boardTemplates as $bTpl)
                                    <option value="board:{{ $bTpl->id }}">{{ $bTpl->title }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </x-select>
                </div>

                <div>
                    <x-input-label for="template-board-title" :value="__('New Board Title (optional)')" />
                    <x-text-input id="template-board-title" placeholder="{{ __('Uses template name if blank') }}" dir="auto" class="w-full mt-1"
                        wire:model="createBoardForm.title" />
                </div>
            @else
                <div class="space-y-2">
                    <x-input-label for="import-json" :value="__('Upload Trello or TreoThings JSON Export')" />
                    <input id="import-json" type="file" wire:model="importFile" accept=".json,application/json,text/plain"
                        class="block w-full text-xs text-slate-600 dark:text-slate-300 file:me-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-300" />
                    <x-input-error :messages="$errors->get('importFile')" class="mt-1" />
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Imports lists, cards, notes, labels, due dates, and checklists cleanly.') }}
                    </p>
                </div>
            @endif

            <div class="flex items-center justify-end gap-2 pt-2">
                <x-secondary-button wire:click="$dispatch('closeModal')">{{ __('Cancel') }}</x-secondary-button>
                <x-primary-button>
                    {{ $mode === 'import' ? __('Import Board') : __('Create Board') }}
                </x-primary-button>
            </div>
        </form>
    </div>
</x-modal-wrapper>
