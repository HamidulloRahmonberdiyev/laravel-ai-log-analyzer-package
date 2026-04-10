<?php

declare(strict_types=1);

return [
    'ai' => [
        'provider' => env('AI_PROVIDER', 'ollama'),
    ],

    'providers' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => 'gpt-4o-mini',
        ],

        'ollama' => [
            'url' => env('OLLAMA_URL', 'http://localhost:11434'),
            'model' => 'phi3',
        ],
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],

    'queue' => [
        'enabled' => true,
    ],

    'rate_limit' => [
        'enabled' => true,
        'cache_ttl' => 600,
    ],
];
