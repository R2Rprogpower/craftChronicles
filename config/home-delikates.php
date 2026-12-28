<?php

declare(strict_types=1);

return [
    'store' => [
        'name' => env('STORE_NAME', 'Домашні делікатеси'),
        'tagline' => env('STORE_TAGLINE', 'Крафтові ковбаси та копченості від виробника'),
        'about' => env('STORE_ABOUT', 'Офіційний магазин виробника натуральних ковбас та копченостей.'),
        'locale' => env('STORE_LOCALE', 'uk'),
        'currency' => env('STORE_CURRENCY', 'UAH'),
        'timezone' => env('STORE_TIMEZONE', 'Europe/Kyiv'),
        'phone' => env('STORE_PHONE', '+3805013870'),
        'phone_display' => env('STORE_PHONE_DISPLAY', '+38 050 138 70'),
        'hours' => env('STORE_HOURS', 'Пн–Пт · 11:00–16:00'),
        'social_image' => env('STORE_SOCIAL_IMAGE'),
        'theme' => [
            'accent' => env('STORE_THEME_ACCENT', '#f39a56'),
            'surface' => env('STORE_THEME_SURFACE', '#fffaf3'),
        ],
    ],
    'seo' => [
        'title' => env('STORE_SEO_TITLE', 'Домашні делікатеси — крафтові вироби від виробника'),
        'description' => env('STORE_SEO_DESCRIPTION', 'Крафтові ковбаси та копченості від виробника з доставкою Новою поштою.'),
        'indexing_enabled' => (bool) env('STORE_INDEXING_ENABLED', false),
    ],
    'features' => [
        'weighing' => (bool) env('STORE_FEATURE_WEIGHING', true),
        'b2b' => (bool) env('STORE_FEATURE_B2B', true),
        'callbacks' => (bool) env('STORE_FEATURE_CALLBACKS', true),
        'analytics' => false,
    ],
    'minimum_order_minor' => (int) env('HOME_DELIKATES_MINIMUM_ORDER_MINOR', 30000),
    'admin_username' => env('HOME_DELIKATES_ADMIN_USERNAME', 'admin'),
    'admin_password_hash' => env(
        'HOME_DELIKATES_ADMIN_PASSWORD_HASH',
        hash('sha256', implode('', range(1, 5)))
    ),
    'manager_username' => env('HOME_DELIKATES_MANAGER_USERNAME'),
    'manager_password_hash' => env('HOME_DELIKATES_MANAGER_PASSWORD_HASH'),
    'notifications' => [
        'telegram_bot_token' => env('HOME_DELIKATES_TELEGRAM_BOT_TOKEN'),
        'sms_api_token' => env('HOME_DELIKATES_SMS_API_TOKEN'),
        'whatsapp_api_token' => env('HOME_DELIKATES_WHATSAPP_API_TOKEN'),
        'viber_api_token' => env('HOME_DELIKATES_VIBER_API_TOKEN'),
    ],
];
