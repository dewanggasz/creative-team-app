<?php

/*
|--------------------------------------------------------------------------
| AI Insight: multi-provider dengan sistem cadangan (fallback)
|--------------------------------------------------------------------------
| Provider dicoba berurutan sesuai AI_PROVIDER_ORDER. Provider yang API key
| atau nama modelnya kosong otomatis dilewati, jadi kamu cukup mengisi .env
| untuk provider yang memang kamu punya.
|
| Driver yang tersedia:
|   - gemini : API native Google Gemini (mendukung responseSchema & thinking)
|   - openai : semua API yang kompatibel dengan format OpenAI
|              (Groq, OpenRouter, OpenAI, DeepSeek, Mistral, Together, dll.)
|
| Untuk menambah provider baru yang kompatibel OpenAI, salin salah satu blok
| di bawah, ganti base_url, lalu tambahkan namanya ke AI_PROVIDER_ORDER.
|
| Setelah mengubah file ini atau .env, jalankan: php artisan config:clear
*/

return [

    'order' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('AI_PROVIDER_ORDER', 'gemini,gemini_backup,groq,openrouter,openai'))
    ))),

    // Batas waktu satu request ke satu provider (detik).
    'timeout' => (int) env('AI_TIMEOUT', 30),
    'connect_timeout' => (int) env('AI_CONNECT_TIMEOUT', 8),

    // Batas waktu total semua percobaan (detik). Jaga agar di bawah timeout
    // web server kamu (nginx fastcgi_read_timeout bawaannya 60 detik).
    'total_budget' => (int) env('AI_TOTAL_BUDGET', 55),

    // Rendah = lebih konsisten dan faktual. Untuk laporan, 0.3–0.5 ideal.
    'temperature' => (float) env('AI_TEMPERATURE', 0.4),

    'providers' => [

        'gemini' => [
            'label' => 'Gemini',
            'driver' => 'gemini',
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-3.8-flash'),
            // minimal | low | medium | high. "low" jauh lebih cepat daripada bawaan.
            // Kosongkan untuk model yang tidak mendukung thinkingLevel.
            'thinking_level' => env('GEMINI_THINKING_LEVEL', 'low'),
        ],

        // Model Gemini lain dengan API key yang sama. Kuota & beban server
        // dihitung per model, jadi ini cadangan murah saat model utama sibuk.
        'gemini_backup' => [
            'label' => 'Gemini (cadangan)',
            'driver' => 'gemini',
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_BACKUP_MODEL', 'gemini-3.5-flash-lite'),
            'thinking_level' => env('GEMINI_BACKUP_THINKING_LEVEL'),
        ],

        'groq' => [
            'label' => 'Groq',
            'driver' => 'openai',
            'base_url' => 'https://api.groq.com/openai/v1',
            'api_key' => env('GROQ_API_KEY'),
            'model' => env('GROQ_MODEL'),
            'json_mode' => true,
            // Untuk model penalaran (gpt-oss): low = cepat, medium = lebih teliti.
            // Kosongkan bila memakai model non-penalaran.
            'reasoning_effort' => env('GROQ_REASONING_EFFORT', 'low'),
        ],

        'openrouter' => [
            'label' => 'OpenRouter',
            'driver' => 'openai',
            'base_url' => 'https://openrouter.ai/api/v1',
            'api_key' => env('OPENROUTER_API_KEY'),
            'model' => env('OPENROUTER_MODEL'),
            // Matikan (false) bila model pilihanmu menolak response_format.
            'json_mode' => (bool) env('OPENROUTER_JSON_MODE', true),
        ],

        'openai' => [
            'label' => 'OpenAI',
            'driver' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL'),
            'json_mode' => true,
            'reasoning_effort' => env('OPENAI_REASONING_EFFORT', 'low'),
            // Model GPT-5 ke atas umumnya hanya menerima temperature bawaan,
            // jadi parameter ini tidak dikirim kecuali diaktifkan.
            'send_temperature' => (bool) env('OPENAI_SEND_TEMPERATURE', false),
        ],
    ],
];