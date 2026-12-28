<?php

return [
    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
        // Off so that a login whose stored password is not a hash is refused, rather than answered with an error page.
        'verify' => false,
        'limit' => null,
    ],
];
