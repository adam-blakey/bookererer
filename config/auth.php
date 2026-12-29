<?php

return [
    'passwords' => [
        'users' => [
            'provider' => 'users',
            // The old app has its own password_reset_tokens table, with different columns.
            'table' => 'password_resets',
            'expire' => 60 * 24,
            'throttle' => 60,
        ],
    ],
];
