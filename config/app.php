<?php

// Only what differs from the framework's defaults, which Laravel merges in.
return [
    'name' => env('APP_NAME', 'Bookererer'),
    'timezone' => 'Europe/London',

    'logo_url' => env('APP_LOGO_URL'),
    'owner' => env('APP_OWNER', 'Keiron Anderson'),
    'owner_url' => env('APP_OWNER_URL', 'https://keironanderson.co.uk'),
    'owner_photo_url' => env('APP_OWNER_PHOTO_URL', 'https://keironanderson.co.uk/wp-content/uploads/2020/09/keiron_anderson_24_feb.jpg'),
];
