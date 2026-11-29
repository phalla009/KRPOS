<?php

return [
    // Which AI backend to use: 'anthropic' (Claude, paid) or 'openai'
    // (any OpenAI-compatible API: Google Gemini, Groq, OpenRouter, Ollama...).
    'provider' => env('AI_PROVIDER', 'anthropic'),

    // Used when AI_PROVIDER=openai
    'openai' => [
        'base_url' => env('AI_OPENAI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/openai'),
        'api_key'  => env('AI_OPENAI_API_KEY'),
        'model'    => env('AI_OPENAI_MODEL', 'gemini-3.8-flash'),
        'fallback_model' => env('AI_OPENAI_FALLBACK_MODEL'),
    ],

    // Anthropic (Claude) API
    'api_key'    => env('ANTHROPIC_API_KEY'),
    'model'      => env('AI_MODEL', 'claude-sonnet-5-5'),
    'max_tokens' => (int) env('AI_MAX_TOKENS', 1500),
    'timeout'    => (int) env('AI_TIMEOUT', 60),   // seconds per API call
    'max_steps'  => (int) env('AI_MAX_STEPS', 6),  // max tool-call rounds per question

    // DB connection the tools use. Define 'ai_readonly' in config/database.php
    // (see INSTALL.md). Falls back to the default connection if no AI user is set.
    'db_connection' => env('AI_DB_CONNECTION', env('AI_DB_USERNAME') ? 'ai_readonly' : env('DB_CONNECTION', 'mysql')),

    // Shown to the model so answers match your shop.
    'shop_name' => env('AI_SHOP_NAME', 'KR Coffee'),
    'currency'  => env('AI_CURRENCY', 'USD'),

    // Permission slug (table `permissions`) allowed to use the chat.
    'permission' => 'ai-chat',

    // How many previous messages (user+assistant) to remember per user session.
    'history_messages' => 10,
];