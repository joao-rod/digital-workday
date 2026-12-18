<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default branding
    |--------------------------------------------------------------------------
    |
    | Used by both panels until organizations get their own branding (task 17).
    | Image paths are relative to public/. Set a logo variable to an empty
    | value to show the name as text.
    |
    */

    'name' => env('PLATFORM_NAME', env('APP_NAME', 'Digital Workday')),

    'logo' => env('PLATFORM_LOGO', 'images/logo.svg'),

    'logo_dark' => env('PLATFORM_LOGO_DARK', 'images/logo-dark.svg'),

    'favicon' => env('PLATFORM_FAVICON', 'favicon.ico'),

    /*
    | Display timezone when there is no current organization (e.g. admin
    | panel). The database and the application stay in UTC.
    */

    'timezone' => env('PLATFORM_TIMEZONE', 'America/Sao_Paulo'),

    /*
    |--------------------------------------------------------------------------
    | Default super admin
    |--------------------------------------------------------------------------
    |
    | Created by PlatformAdminSeeder (php artisan migrate --seed). Without a
    | password, "password" is used outside production; in production a random
    | one is generated and printed once.
    |
    */

    'admin' => [
        'name' => env('PLATFORM_ADMIN_NAME', 'Administrador'),
        'email' => env('PLATFORM_ADMIN_EMAIL', 'admin@digitalworkday.local'),
        'password' => env('PLATFORM_ADMIN_PASSWORD'),
    ],

];
