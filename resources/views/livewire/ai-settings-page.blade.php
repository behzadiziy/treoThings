<div>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 dark:text-white leading-tight">
                    {{ __('AI Settings & Audit Log') }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Configure GapGPT or any OpenAI-compatible AI provider for Voice-to-Kanban and Copilots.') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Settings Card -->
        <div class="lg:col-span-6 space-y-5">
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-5">
                <div class="space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Provider Presets') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($presets as $pKey => $preset)
                            <button type="button" wire:click="applyPreset('{{ $pKey }}')"
                                class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $provider === $pKey ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-indigo-400' }}">
                                {{ __($preset['label']) }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <x-input-label for="ai-base-url" :value="__('API Base URL')" />
                        <x-text-input id="ai-base-url" dir="ltr" wire:model="base_url" class="w-full mt-1" />
                        <x-input-error :messages="$errors->get('base_url')" class="mt-1" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <x-input-label for="ai-api-key" :value="__('API Key')" />
                            @if ($maskedKeyHint !== '')
                                <div class="flex items-center gap-2 text-xs">
                                    <span dir="ltr" class="font-mono text-emerald-600 dark:text-emerald-400">{{ $maskedKeyHint }}</span>
                                    <button type="button" wire:click="clearApiKey" class="text-rose-500 hover:underline">{{ __('Clear') }}</button>
                                </div>
                            @endif
                        </div>
                        <x-text-input id="ai-api-key" type="password" dir="ltr" wire:model="api_key"
                            placeholder="{{ $maskedKeyHint !== '' ? __('Leave blank to keep existing key') : __('Paste your GapGPT API key...') }}"
                            class="w-full mt-1" />
                        <x-input-error :messages="$errors->get('api_key')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <x-input-label for="ai-chat-model" :value="__('Chat / JSON Model')" />
                            <x-text-input id="ai-chat-model" dir="ltr" wire:model="chat_model" class="w-full mt-1 text-xs" />
                            <x-input-error :messages="$errors->get('chat_model')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="ai-audio-model" :value="__('Audio / Whisper Model')" />
                            <x-text-input id="ai-audio-model" dir="ltr" wire:model="audio_model" class="w-full mt-1 text-xs" />
                            <x-input-error :messages="$errors->get('audio_model')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="ai-temp" :value="__('Temperature')" />
                            <x-text-input id="ai-temp" type="number" step="0.05" min="0" max="2" dir="ltr" wire:model="temperature" class="w-full mt-1 text-xs" />
                            <x-input-error :messages="$errors->get('temperature')" class="mt-1" />
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="is_enabled" class="size-4 rounded border-slate-300 text-indigo-600" />
                        <span>{{ __('Enable AI features across the workspace') }}</span>
                    </label>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <x-secondary-button type="button" wire:click="runConnectionTest" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="runConnectionTest">{{ __('Test Connection') }}</span>
                            <span wire:loading wire:target="runConnectionTest">{{ __('Testing...') }}</span>
                        </x-secondary-button>

                        <x-primary-button>{{ __('Save AI Settings') }}</x-primary-button>
                    </div>
                </form>

                @if ($testResult)
                    <div class="rounded-xl border p-3.5 text-xs {{ $testResult['ok'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200' : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-200' }}">
                        <p class="font-semibold">{{ $testResult['ok'] ? __('Connection OK') : __('Connection Failed') }}</p>
                        <p class="mt-0.5">{{ $testResult['message'] }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Audit Log -->
        <div class="lg:col-span-6">
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Recent AI Runs') }}</h3>
                    <span class="text-xs text-slate-400">{{ __('Last 20') }}</span>
                </div>

                <div class="max-h-[520px] overflow-y-auto kanban-scroll divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($runs as $run)
                        <div class="py-3 space-y-1" wire:key="ai-run-{{ $run->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase {{ $run->status === 'success' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }}">
                                        {{ __($run->status) }}
                                    </span>
                                    <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $run->feature }}</span>
                                    <span class="text-[11px] text-slate-400">({{ $run->model }})</span>
                                </div>
                                <span class="text-[11px] text-slate-400 shrink-0">{{ $run->duration_ms }}ms &middot; {{ $run->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 truncate" dir="auto">
                                {{ $run->user?->name }}: {{ $run->input_summary }}
                            </p>
                            @if ($run->error_message)
                                <p class="text-[11px] text-rose-600 dark:text-rose-400" dir="auto">{{ $run->error_message }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                            {{ __('No AI requests logged yet.') }}
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
