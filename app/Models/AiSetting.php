<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class AiSetting extends Model
{
    protected $fillable = [
        'provider',
        'base_url',
        'api_key_encrypted',
        'chat_model',
        'audio_model',
        'temperature',
        'is_enabled',
        'updated_by',
    ];

    protected $casts = [
        'id' => 'integer',
        'temperature' => 'float',
        'is_enabled' => 'boolean',
        'updated_by' => 'integer',
    ];

    protected $hidden = [
        'api_key_encrypted',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function current(): self
    {
        $setting = static::query()->first();

        if (! $setting) {
            return new static([
                'provider' => config('ai.default_provider', 'gapgpt'),
                'base_url' => config('ai.default_base_url', 'https://api.gapgpt.app/v1'),
                'chat_model' => config('ai.chat_model', 'gpt-4o-mini'),
                'audio_model' => config('ai.audio_model', 'whisper-1'),
                'temperature' => 0.30,
                'is_enabled' => true,
            ]);
        }

        return $setting;
    }

    public function hasApiKey(): bool
    {
        return filled($this->api_key_encrypted) || filled(config('ai.api_key'));
    }

    public function decryptedApiKey(): ?string
    {
        if (filled($this->api_key_encrypted)) {
            try {
                return Crypt::decryptString($this->api_key_encrypted);
            } catch (\Throwable) {
                return null;
            }
        }

        $envKey = config('ai.api_key');

        return filled($envKey) ? (string) $envKey : null;
    }

    public function setPlainApiKey(?string $plainKey): void
    {
        $trimmed = trim((string) $plainKey);
        $this->api_key_encrypted = $trimmed !== '' ? Crypt::encryptString($trimmed) : null;
    }

    public function maskedKeyHint(): string
    {
        $plain = $this->decryptedApiKey();
        if (! filled($plain)) {
            return '';
        }

        $len = strlen($plain);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }

        return substr($plain, 0, 4) . '••••' . substr($plain, -4);
    }
}
