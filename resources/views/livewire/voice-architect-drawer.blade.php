<div
    x-data="{
        recording: false,
        uploading: false,
        seconds: 0,
        timer: null,
        recorder: null,
        chunks: [],
        micError: null,
        get formattedTime() {
            const m = String(Math.floor(this.seconds / 60)).padStart(2, '0');
            const s = String(this.seconds % 60).padStart(2, '0');
            return `${m}:${s}`;
        },
        async toggleRecording() {
            if (this.recording) {
                this.stopRecording();
            } else {
                await this.startRecording();
            }
        },
        async startRecording() {
            this.micError = null;
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.micError = '{{ __("Microphone recording requires HTTPS or localhost. You can upload an audio file or type your command below.") }}';
                return;
            }
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                const preferredTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
                const mimeType = preferredTypes.find((t) => window.MediaRecorder && MediaRecorder.isTypeSupported(t)) || '';
                this.chunks = [];
                this.recorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);

                this.recorder.ondataavailable = (e) => {
                    if (e.data && e.data.size > 0) {
                        this.chunks.push(e.data);
                    }
                };

                this.recorder.onstop = () => {
                    stream.getTracks().forEach((t) => t.stop());
                    clearInterval(this.timer);
                    this.timer = null;

                    const finalMime = this.recorder?.mimeType || 'audio/webm';
                    const ext = finalMime.includes('ogg') ? 'ogg' : (finalMime.includes('mp4') ? 'm4a' : 'webm');
                    const blob = new Blob(this.chunks, { type: finalMime });
                    if (blob.size < 100) {
                        this.micError = '{{ __("Recording was too short. Please try again.") }}';
                        return;
                    }

                    const file = new File([blob], `voice-command.${ext}`, { type: finalMime });
                    this.uploading = true;
                    $wire.upload('audioFile', file, () => {
                        this.uploading = false;
                        $wire.analyzeAudio();
                    }, () => {
                        this.uploading = false;
                        this.micError = '{{ __("Failed to upload recorded audio.") }}';
                    });
                };

                this.recorder.start();
                this.recording = true;
                this.seconds = 0;
                this.timer = setInterval(() => {
                    this.seconds++;
                    if (this.seconds >= 180) {
                        this.stopRecording();
                    }
                }, 1000);
            } catch (err) {
                this.micError = '{{ __("Could not access microphone. Allow permission or upload an audio file.") }}';
            }
        },
        stopRecording() {
            if (this.recorder && this.recorder.state !== 'inactive') {
                this.recorder.stop();
            }
            this.recording = false;
        }
    }"
    @open-voice-architect.window="$wire.openDrawer($event.detail?.boardId ?? null)"
    @keydown.escape.window="if ($wire.open) { stopRecording(); $wire.closeDrawer(); }"
>
    @if ($open && $canUseVoice)
        <div class="fixed inset-0 z-50 flex justify-end">
            <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-[2px]" wire:click="closeDrawer" @click="stopRecording()"></div>

            <div class="relative z-10 w-full max-w-2xl bg-white dark:bg-slate-900 border-s border-slate-200 dark:border-slate-800 shadow-2xl flex flex-col h-full">
                {{-- Header --}}
                <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-gradient-to-r from-indigo-600/10 via-violet-600/5 to-transparent">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="size-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-sm shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h2 class="font-bold text-base text-slate-900 dark:text-white truncate">{{ __('Voice-to-Kanban AI Architect') }}</h2>
                                <span class="rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide">
                                    {{ strtoupper($aiProvider) }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                {{ __('Speak or describe a project to create boards, lists, tasks, and new team members automatically.') }}
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeDrawer" @click="stopRecording()" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-slate-800 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Body --}}
                <div class="flex-1 overflow-y-auto kanban-scroll p-5 space-y-5">
                    @if (! $aiEnabled)
                        <div class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-800 px-4 py-3 text-xs text-amber-800 dark:text-amber-300">
                            {{ __('AI features are currently disabled by your administrator. Enable AI in AI Settings to run commands.') }}
                        </div>
                    @endif

                    @if ($errorMessage)
                        <div class="rounded-xl border border-rose-300 bg-rose-50 dark:bg-rose-950/40 dark:border-rose-800 px-4 py-3 text-xs text-rose-700 dark:text-rose-300">
                            {{ $errorMessage }}
                        </div>
                    @endif

                    <div x-show="micError" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-800 px-4 py-3 text-xs text-amber-800 dark:text-amber-300" x-text="micError"></div>

                    {{-- Execution Receipt --}}
                    @if ($resultSummary)
                        <div class="rounded-2xl border border-emerald-300 dark:border-emerald-800 bg-emerald-50/70 dark:bg-emerald-950/30 p-5 space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 text-white px-2.5 py-0.5 text-[11px] font-semibold">
                                        {{ __('Applied Successfully') }}
                                    </span>
                                    <h3 class="mt-2 text-base font-bold text-slate-900 dark:text-white">{{ $resultSummary['board_title'] }}</h3>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                        {{ __('Created :cols lists and :cards cards.', ['cols' => $resultSummary['columns_created'], 'cards' => $resultSummary['cards_created']]) }}
                                    </p>
                                </div>
                                <a href="{{ route('boards.show', $resultSummary['board_id']) }}" wire:navigate
                                    class="rounded-lg bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition shrink-0">
                                    {{ __('Open Board') }}
                                </a>
                            </div>

                            @if (! empty($resultSummary['created_users']))
                                <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/80 bg-white dark:bg-slate-900 p-3.5 space-y-2">
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100">
                                        {{ __('New Team Accounts Created (save these temporary passwords now)') }}
                                    </p>
                                    <div class="space-y-1.5">
                                        @foreach ($resultSummary['created_users'] as $cu)
                                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 dark:bg-slate-800/70 px-3 py-2 text-xs">
                                                <div>
                                                    <span class="font-semibold text-slate-900 dark:text-white">{{ $cu['name'] }}</span>
                                                    <span class="text-slate-500 dark:text-slate-400 ms-1">({{ $cu['email'] }})</span>
                                                    <span class="ms-2 rounded bg-indigo-100 dark:bg-indigo-950 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300">{{ $cu['role'] }} · {{ $cu['board_permission'] }}</span>
                                                </div>
                                                <code class="rounded bg-slate-900 text-emerald-300 px-2 py-0.5 font-mono text-[11px] select-all" dir="ltr">{{ $cu['password'] }}</code>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="flex justify-end">
                                <button type="button" wire:click="resetSession"
                                    class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-800">
                                    {{ __('New Voice Command') }}
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Input Section (Voice + Upload + Transcript) --}}
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/40 p-4 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <button type="button" @click="toggleRecording()" :disabled="uploading"
                                    :class="recording ? 'bg-rose-600 hover:bg-rose-500 ring-4 ring-rose-500/25 animate-pulse' : 'bg-indigo-600 hover:bg-indigo-500'"
                                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition disabled:opacity-60">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" />
                                    </svg>
                                    <span x-show="!recording">{{ __('Start Voice Recording') }}</span>
                                    <span x-show="recording" x-cloak>{{ __('Stop Recording') }} (<span x-text="formattedTime"></span>)</span>
                                </button>

                                <span x-show="uploading" x-cloak class="text-xs font-medium text-indigo-600 dark:text-indigo-400">
                                    {{ __('Uploading audio & transcribing...') }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <label class="text-xs text-slate-500 dark:text-slate-400">{{ __('Speech Language') }}:</label>
                                <select wire:model="language" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-200 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">{{ __('Auto-detect') }}</option>
                                    <option value="fa">{{ __('Persian (Farsi)') }}</option>
                                    <option value="en">{{ __('English') }}</option>
                                </select>
                            </div>
                        </div>

                        {{-- Upload existing voice note --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2.5">
                            <div class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 min-w-0">
                                <span class="font-medium shrink-0">{{ __('Or upload voice message:') }}</span>
                                <input type="file" wire:model="audioFile" accept="audio/*" class="text-xs text-slate-500 file:me-2 file:rounded-md file:border-0 file:bg-slate-100 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-slate-700 dark:file:bg-slate-800 dark:file:text-slate-200" />
                            </div>
                            @if ($audioFile)
                                <button type="button" wire:click="analyzeAudio" wire:loading.attr="disabled" wire:target="analyzeAudio"
                                    class="rounded-lg bg-slate-900 dark:bg-indigo-600 hover:opacity-90 px-3 py-1.5 text-xs font-semibold text-white shrink-0">
                                    {{ __('Transcribe & Plan') }}
                                </button>
                            @endif
                        </div>
                        <x-input-error :messages="$errors->get('audioFile')" />

                        {{-- Transcript / Command box --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    {{ __('Voice Transcript or Instruction') }}
                                </label>
                                @if ($currentBoardId)
                                    <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[10px] font-medium text-emerald-700 dark:text-emerald-300">
                                        {{ __('Current board context active') }}
                                    </span>
                                @endif
                            </div>
                            <textarea wire:model="transcript" rows="4" dir="auto"
                                placeholder="{{ __('Example: Create a new project called Mobile App Redesign with Backlog, In Progress, and QA columns. Add task Design onboarding flow due next Friday with high priority, assign it to Sara (new UI designer sara@team.local), and add task Setup CI/CD for Behzad.') }}"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                            <x-input-error :messages="$errors->get('transcript')" class="mt-1" />
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" wire:model="autoApply" class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>{{ __('Auto-apply without blueprint review') }}</span>
                            </label>

                            <button type="button" wire:click="analyzeTranscript" wire:loading.attr="disabled" wire:target="analyzeTranscript,analyzeAudio"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm transition disabled:opacity-60">
                                <span wire:loading.remove wire:target="analyzeTranscript,analyzeAudio">{{ __('Generate Kanban Plan') }}</span>
                                <span wire:loading wire:target="analyzeTranscript,analyzeAudio">{{ __('AI is analyzing...') }}</span>
                            </button>
                        </div>
                    </div>

                    {{-- Editable Blueprint Preview --}}
                    @if ($blueprint)
                        <div class="rounded-2xl border-2 border-indigo-200 dark:border-indigo-900/80 bg-white dark:bg-slate-900 p-4 space-y-5 shadow-sm">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
                                <div>
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                                        {{ __('Blueprint Preview — Review & Edit Before Applying') }}
                                    </span>
                                    @if (! empty($blueprint['summary']))
                                        <p class="text-sm text-slate-700 dark:text-slate-200 mt-1" dir="auto">{{ $blueprint['summary'] }}</p>
                                    @endif
                                </div>
                                <button type="button" wire:click="$set('blueprint', null)" class="text-xs text-slate-400 hover:text-rose-500 shrink-0">
                                    {{ __('Discard') }}
                                </button>
                            </div>

                            {{-- Target Board --}}
                            <div class="space-y-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 p-3.5 border border-slate-200 dark:border-slate-800">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ __('Target Board') }}</h4>
                                    <div class="inline-flex rounded-lg bg-slate-200/80 dark:bg-slate-900 p-0.5 text-xs">
                                        <button type="button" wire:click="$set('blueprint.board.action', 'create')"
                                            class="px-2.5 py-1 rounded-md font-medium transition {{ ($blueprint['board']['action'] ?? 'create') === 'create' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400' }}">
                                            {{ __('Create New Board') }}
                                        </button>
                                        <button type="button" wire:click="$set('blueprint.board.action', 'existing')"
                                            class="px-2.5 py-1 rounded-md font-medium transition {{ ($blueprint['board']['action'] ?? 'create') === 'existing' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400' }}">
                                            {{ __('Use Existing Board') }}
                                        </button>
                                    </div>
                                </div>

                                @if (($blueprint['board']['action'] ?? 'create') === 'existing')
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">{{ __('Select Board') }}</label>
                                        <select wire:model="blueprint.board.existing_board_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white">
                                            <option value="">{{ __('Choose a board...') }}</option>
                                            @foreach ($editableBoards as $b)
                                                <option value="{{ $b->id }}">{{ $b->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @else
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">{{ __('Board Title') }}</label>
                                            <input type="text" wire:model="blueprint.board.title" dir="auto" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">{{ __('Workspace (Optional)') }}</label>
                                            <select wire:model="blueprint.board.workspace_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white">
                                                <option value="">{{ __('Personal Board') }}</option>
                                                @foreach ($workspaces as $ws)
                                                    <option value="{{ $ws->id }}">{{ $ws->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">{{ __('Theme') }}</label>
                                            <select wire:model="blueprint.board.theme" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white">
                                                @foreach ($themes as $theme)
                                                    <option value="{{ $theme->value }}">{{ $theme->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">{{ __('Description') }}</label>
                                            <input type="text" wire:model="blueprint.board.description" dir="auto" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white" />
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- Kanban Columns --}}
                            <div class="space-y-2.5">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                    {{ __('Kanban Lists (:count)', ['count' => count($blueprint['columns'] ?? [])]) }}
                                </h4>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($blueprint['columns'] ?? [] as $colIdx => $colName)
                                        <div class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1" wire:key="bp-col-{{ $colIdx }}">
                                            <input type="text" wire:model="blueprint.columns.{{ $colIdx }}" dir="auto" class="w-28 border-0 bg-transparent p-0 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:ring-0" />
                                            <button type="button" wire:click="removeColumn({{ $colIdx }})" class="text-slate-400 hover:text-rose-500 text-xs font-bold">×</button>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="text" wire:model="newColumnTitle" wire:keydown.enter.prevent="addColumn" dir="auto" placeholder="{{ __('Add another list...') }}"
                                        class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white" />
                                    <button type="button" wire:click="addColumn" class="rounded-lg border border-slate-300 dark:border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                        + {{ __('Add List') }}
                                    </button>
                                </div>
                            </div>

                            {{-- New Users --}}
                            @if ($canCreateUsers)
                                <div class="space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                            {{ __('New Users to Create & Invite (:count)', ['count' => count($blueprint['new_users'] ?? [])]) }}
                                        </h4>
                                        <button type="button" wire:click="addNewUserRow" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                            + {{ __('Add New User') }}
                                        </button>
                                    </div>
                                    @if (empty($blueprint['new_users']))
                                        <p class="text-xs text-slate-400">{{ __('All mentioned people matched existing team members or no new accounts were requested.') }}</p>
                                    @else
                                        <div class="space-y-2">
                                            @foreach ($blueprint['new_users'] as $uIdx => $uSpec)
                                                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3 space-y-2" wire:key="bp-user-{{ $uIdx }}">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 dark:text-slate-100 cursor-pointer">
                                                            <input type="checkbox" wire:model="blueprint.new_users.{{ $uIdx }}.approved" class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                                            <span>{{ __('Create this user') }}</span>
                                                        </label>
                                                        <button type="button" wire:click="removeNewUserRow({{ $uIdx }})" class="text-xs text-slate-400 hover:text-rose-500">{{ __('Remove') }}</button>
                                                    </div>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <input type="text" wire:model="blueprint.new_users.{{ $uIdx }}.name" placeholder="{{ __('Name') }}" dir="auto" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white" />
                                                        <input type="email" wire:model="blueprint.new_users.{{ $uIdx }}.email" placeholder="{{ __('Email') }}" dir="ltr" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white" />
                                                        <input type="text" wire:model="blueprint.new_users.{{ $uIdx }}.job_title" placeholder="{{ __('Job Title') }}" dir="auto" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white" />
                                                        <div class="grid grid-cols-2 gap-2">
                                                            <select wire:model="blueprint.new_users.{{ $uIdx }}.role_slug" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white">
                                                                @foreach ($roles as $role)
                                                                    <option value="{{ $role->slug }}">{{ $role->name }}</option>
                                                                @endforeach
                                                            </select>
                                                            <select wire:model="blueprint.new_users.{{ $uIdx }}.board_permission" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white">
                                                                @foreach ($boardPermissions as $bp)
                                                                    <option value="{{ $bp->value }}">{{ __($bp->value) }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- Proposed Cards --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                        {{ __('Cards & Assignments (:count)', ['count' => count($blueprint['cards'] ?? [])]) }}
                                    </h4>
                                    <button type="button" wire:click="addCardRow" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                        + {{ __('Add Card') }}
                                    </button>
                                </div>

                                <div class="space-y-3">
                                    @foreach ($blueprint['cards'] ?? [] as $cIdx => $cardSpec)
                                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3.5 space-y-2.5" wire:key="bp-card-{{ $cIdx }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <input type="text" wire:model="blueprint.cards.{{ $cIdx }}.title" dir="auto" placeholder="{{ __('Card title') }}"
                                                    class="flex-1 rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-semibold text-slate-900 dark:text-white" />
                                                <button type="button" wire:click="removeCardRow({{ $cIdx }})" class="rounded-lg p-1.5 text-slate-400 hover:text-rose-500 text-xs font-semibold">
                                                    {{ __('Remove') }}
                                                </button>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                <select wire:model="blueprint.cards.{{ $cIdx }}.column" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white">
                                                    @foreach ($blueprint['columns'] ?? [] as $colOpt)
                                                        <option value="{{ $colOpt }}">{{ $colOpt }}</option>
                                                    @endforeach
                                                    @if (! in_array($cardSpec['column'] ?? '', $blueprint['columns'] ?? [], true) && ! empty($cardSpec['column']))
                                                        <option value="{{ $cardSpec['column'] }}">{{ $cardSpec['column'] }}</option>
                                                    @endif
                                                </select>

                                                <select wire:model="blueprint.cards.{{ $cIdx }}.priority" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white">
                                                    <option value="">{{ __('No Priority') }}</option>
                                                    @foreach ($priorities as $prio)
                                                        <option value="{{ $prio->value }}">{{ $prio->label() }}</option>
                                                    @endforeach
                                                </select>

                                                <input type="date" wire:model="blueprint.cards.{{ $cIdx }}.due_date" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-white" />
                                            </div>

                                            <textarea wire:model="blueprint.cards.{{ $cIdx }}.notes" rows="2" dir="auto" placeholder="{{ __('Notes...') }}"
                                                class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-200"></textarea>

                                            {{-- Assignees & Metadata chips --}}
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 me-1">{{ __('Assignees:') }}</span>
                                                @foreach ($teamUsers as $u)
                                                    @php
                                                        $assigned = in_array($u->id, array_map('intval', $cardSpec['assignee_ids'] ?? []), true);
                                                    @endphp
                                                    <button type="button" wire:click="toggleCardAssignee({{ $cIdx }}, {{ $u->id }})"
                                                        class="rounded-full px-2 py-0.5 text-[11px] font-medium border transition {{ $assigned ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-300 dark:border-slate-700 hover:border-indigo-400' }}">
                                                        {{ $u->name }}
                                                    </button>
                                                @endforeach

                                                @foreach ($cardSpec['spoken_assignees'] ?? [] as $spoken)
                                                    <span class="rounded-full bg-violet-100 dark:bg-violet-950/60 text-violet-700 dark:text-violet-300 px-2 py-0.5 text-[10px] font-medium">
                                                        🎙️ {{ $spoken }}
                                                    </span>
                                                @endforeach
                                            </div>

                                            @if (! empty($cardSpec['labels']) || ! empty($cardSpec['checklists']))
                                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500 dark:text-slate-400">
                                                    @foreach ($cardSpec['labels'] ?? [] as $lbl)
                                                        <span class="rounded bg-slate-200 dark:bg-slate-700 px-1.5 py-0.5 font-semibold text-slate-700 dark:text-slate-200">{{ $lbl['name'] ?? '' }}</span>
                                                    @endforeach
                                                    @foreach ($cardSpec['checklists'] ?? [] as $cl)
                                                        <span class="rounded bg-emerald-100 dark:bg-emerald-950/60 px-1.5 py-0.5 text-emerald-700 dark:text-emerald-300">
                                                            ☑ {{ $cl['title'] ?? __('Checklist') }} ({{ count($cl['items'] ?? []) }})
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                                <button type="button" wire:click="$set('blueprint', null)"
                                    class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                    {{ __('Cancel') }}
                                </button>
                                <button type="button" wire:click="applyBlueprint" wire:loading.attr="disabled" wire:target="applyBlueprint"
                                    class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-5 py-2 text-xs font-semibold text-white shadow-sm transition disabled:opacity-60">
                                    <span wire:loading.remove wire:target="applyBlueprint">{{ __('Confirm & Build Board') }}</span>
                                    <span wire:loading wire:target="applyBlueprint">{{ __('Applying...') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
