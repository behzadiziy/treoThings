<?php

namespace App\Livewire;

use App\Models\AiRun;
use App\Models\AiSetting;
use App\Services\AI\AiClient;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

class AiSettingsPage extends Component
{
    public string $provider = 'gapgpt';

    public string $base_url = 'https://api.gapgpt.app/v1';

    public string $api_key = '';

    public string $chat_model = 'gpt-4o-mini';

    public string $audio_model = 'whisper-1';

    public string $temperature = '0.3';

    public bool $is_enabled = true;

    public string $maskedKeyHint = '';

    public ?array $testResult = null;

    public function mount(): void
    {
        if (! auth()->user()->hasPermission('ai.settings')) {
            abort(403);
        }

        $setting = AiSetting::current();
        $this->provider = $setting->provider;
        $this->base_url = $setting->base_url;
        $this->chat_model = $setting->chat_model;
        $this->audio_model = $setting->audio_model;
        $this->temperature = (string) $setting->temperature;
        $this->is_enabled = (bool) $setting->is_enabled;
        $this->maskedKeyHint = $setting->maskedKeyHint();
    }

    public function applyPreset(string $presetKey): void
    {
        $presets = config('ai.presets', []);
        if (! isset($presets[$presetKey])) {
            return;
        }

        $preset = $presets[$presetKey];
        $this->provider = $presetKey;
        $this->base_url = $preset['base_url'];
        $this->chat_model = $preset['chat_model'];
        $this->audio_model = $preset['audio_model'];
        $this->testResult = null;
    }

    public function save(): void
    {
        if (! auth()->user()->hasPermission('ai.settings')) {
            abort(403);
        }

        $presetKeys = array_keys(config('ai.presets', []));

        $this->validate([
            'provider' => ['required', Rule::in($presetKeys)],
            'base_url' => ['required', 'string', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'chat_model' => ['required', 'string', 'max:100'],
            'audio_model' => ['required', 'string', 'max:100'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'is_enabled' => ['boolean'],
        ]);

        $setting = AiSetting::query()->first() ?? new AiSetting();
        $setting->provider = $this->provider;
        $setting->base_url = rtrim(trim($this->base_url), '/');
        $setting->chat_model = trim($this->chat_model);
        $setting->audio_model = trim($this->audio_model);
        $setting->temperature = (float) $this->temperature;
        $setting->is_enabled = $this->is_enabled;
        $setting->updated_by = auth()->id();

        if (trim($this->api_key) !== '') {
            $setting->setPlainApiKey($this->api_key);
        }

        $setting->save();

        $this->api_key = '';
        $this->maskedKeyHint = $setting->maskedKeyHint();
        $this->testResult = null;

        $this->dispatch('toast', message: __('AI settings saved.'));
    }

    public function clearApiKey(): void
    {
        if (! auth()->user()->hasPermission('ai.settings')) {
            abort(403);
        }

        $setting = AiSetting::query()->first();
        if ($setting) {
            $setting->update([
                'api_key_encrypted' => null,
                'updated_by' => auth()->id(),
            ]);
        }

        $this->api_key = '';
        $this->maskedKeyHint = '';
        $this->dispatch('toast', message: __('API key removed.'), type: 'info');
    }

    public function runConnectionTest(AiClient $client): void
    {
        if (! auth()->user()->hasPermission('ai.settings')) {
            abort(403);
        }

        $this->testResult = $client->testConnection(auth()->user());
    }

    #[Layout('layouts.app')]
    public function render()
    {
        return view('livewire.ai-settings-page', [
            'presets' => config('ai.presets', []),
            'runs' => AiRun::with('user')->latest('id')->limit(20)->get(),
        ]);
    }
}
