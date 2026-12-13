<?php

return [
    'default_provider' => env('AI_PROVIDER', 'gapgpt'),
    'default_base_url' => env('AI_BASE_URL', 'https://api.gapgpt.app/v1'),
    'api_key' => env('AI_API_KEY'),
    'chat_model' => env('AI_CHAT_MODEL', 'gpt-4o-mini'),
    'audio_model' => env('AI_AUDIO_MODEL', 'whisper-1'),
    'timeout' => (int) env('AI_TIMEOUT', 90),
    'rate_limit_per_minute' => (int) env('AI_RATE_LIMIT', 30),

    'presets' => [
        'gapgpt' => [
            'label' => 'GapGPT (.app)',
            'base_url' => 'https://api.gapgpt.app/v1',
            'chat_model' => 'gpt-4o-mini',
            'audio_model' => 'whisper-1',
            'requires_key' => true,
        ],
        'gapgpt_ir' => [
            'label' => 'GapGPT (.ir)',
            'base_url' => 'https://api.gapgpt.ir/v1',
            'chat_model' => 'gpt-4o-mini',
            'audio_model' => 'whisper-1',
            'requires_key' => true,
        ],
        'openai' => [
            'label' => 'OpenAI',
            'base_url' => 'https://api.openai.com/v1',
            'chat_model' => 'gpt-4o-mini',
            'audio_model' => 'whisper-1',
            'requires_key' => true,
        ],
        'openrouter' => [
            'label' => 'OpenRouter',
            'base_url' => 'https://openrouter.ai/api/v1',
            'chat_model' => 'openai/gpt-4o-mini',
            'audio_model' => 'whisper-1',
            'requires_key' => true,
        ],
        'ollama' => [
            'label' => 'Ollama (Local)',
            'base_url' => 'http://127.0.0.1:11434/v1',
            'chat_model' => 'llama3.1',
            'audio_model' => 'whisper-1',
            'requires_key' => false,
        ],
        'mock' => [
            'label' => 'Demo / Mock AI (Offline)',
            'base_url' => 'mock://local',
            'chat_model' => 'mock-architect',
            'audio_model' => 'mock-whisper',
            'requires_key' => false,
        ],
    ],
];
