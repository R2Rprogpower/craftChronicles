<?php

declare(strict_types=1);

return [
    'admin_username' => env('HOME_DELIKATES_ADMIN_USERNAME', 'admin'),
    'admin_password_hash' => env(
        'HOME_DELIKATES_ADMIN_PASSWORD_HASH',
        hash('sha256', implode('', range(1, 5)))
    ),
    'notifications' => [
        'telegram_bot_token' => env('HOME_DELIKATES_TELEGRAM_BOT_TOKEN'),
        'sms_api_token' => env('HOME_DELIKATES_SMS_API_TOKEN'),
        'whatsapp_api_token' => env('HOME_DELIKATES_WHATSAPP_API_TOKEN'),
        'viber_api_token' => env('HOME_DELIKATES_VIBER_API_TOKEN'),
    ],
];
