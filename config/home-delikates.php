<?php

declare(strict_types=1);

return [
    'admin_username' => env('HOME_DELIKATES_ADMIN_USERNAME', 'admin'),
    'admin_password_hash' => env(
        'HOME_DELIKATES_ADMIN_PASSWORD_HASH',
        hash('sha256', implode('', range(1, 5)))
    ),
];
