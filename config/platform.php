<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identidade padrão da plataforma
    |--------------------------------------------------------------------------
    |
    | Usada no painel admin e no painel app enquanto a organização não tiver
    | identidade visual própria (tarefa 17). Caminhos de imagem são relativos
    | a public/. Defina a variável vazia para exibir só o nome em texto.
    |
    */

    'name' => env('PLATFORM_NAME', env('APP_NAME', 'Digital Workday')),

    'logo' => env('PLATFORM_LOGO', 'images/logo.svg'),

    'logo_dark' => env('PLATFORM_LOGO_DARK', 'images/logo-dark.svg'),

    'favicon' => env('PLATFORM_FAVICON', 'favicon.ico'),

    /*
    |--------------------------------------------------------------------------
    | Super administrador padrão
    |--------------------------------------------------------------------------
    |
    | Criado pelo PlatformAdminSeeder (php artisan migrate --seed). Se o e-mail
    | já existir, o usuário só é promovido e a senha não é alterada. Sem senha
    | definida, usa "password" fora de produção; em produção gera uma senha
    | aleatória e a exibe uma única vez no console.
    |
    */

    'admin' => [
        'name' => env('PLATFORM_ADMIN_NAME', 'Administrador'),
        'email' => env('PLATFORM_ADMIN_EMAIL', 'admin@digitalworkday.local'),
        'password' => env('PLATFORM_ADMIN_PASSWORD'),
    ],

];
