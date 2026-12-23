<?php

return [
    // Batas tiket aktif per teknisi.
    'max_active_tickets' => 3,
    // Jam shift berlaku untuk semua teknisi (WIB). Shift boleh melewati tengah malam.
    'shifts' => [
        'shift1' => [
            'label' => 'Shift 1',
            'start' => env('SHIFT_1_START', '07:00'),
            'end' => env('SHIFT_1_END', '15:00'),
            'break_start' => env('SHIFT_1_BREAK_START', '12:00') ?: null,
            'break_end' => env('SHIFT_1_BREAK_END', '13:00') ?: null,
        ],
        'shift2' => [
            'label' => 'Shift 2',
            'start' => env('SHIFT_2_START', '15:00'),
            'end' => env('SHIFT_2_END', '23:00'),
            'break_start' => env('SHIFT_2_BREAK_START', '18:00') ?: null,
            'break_end' => env('SHIFT_2_BREAK_END', '19:00') ?: null,
        ],
        'shift3' => [
            'label' => 'Shift 3',
            'start' => env('SHIFT_3_START', '23:00'),
            'end' => env('SHIFT_3_END', '07:00'),
            'break_start' => env('SHIFT_3_BREAK_START', '03:00') ?: null,
            'break_end' => env('SHIFT_3_BREAK_END', '04:00') ?: null,
        ],
    ],

    // Aging antrean: tiap interval menunggu, prioritas efektif naik satu tingkat.
    'aging' => [
        'interval_minutes' => (int) env('TICKET_AGING_INTERVAL_MINUTES', 60), // 0 = nonaktif
        'max_boost' => (int) env('TICKET_AGING_MAX_BOOST', 3), // 3 = Rendah bisa sampai Mendesak
    ],

    'poll_interval' => (int) env('TICKET_POLL_INTERVAL', 5),
    'auto_close_hours' => (int) env('TICKET_AUTO_CLOSE_HOURS', 24),
    'sidebar_cache_seconds' => (int) env('SIDEBAR_CACHE_SECONDS', 30),

    'attachment' => [
        'max_kb' => 5120,
        'mimes' => 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip',
    ],

    'chatbot' => [
        'mode' => env('CHATBOT_MODE', 'faq'),
        'api_url' => env('CHATBOT_API_URL', 'https://api.openai.com/v1/chat/completions'),
        'api_key' => env('CHATBOT_API_KEY'),
        'model' => env('CHATBOT_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('CHATBOT_TIMEOUT', 20),
    ],

    'priority_weights' => [
        'low' => 1,
        'medium' => 2,
        'high' => 3,
        'urgent' => 4,
    ],
];
