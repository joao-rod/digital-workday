<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identidade padrão da plataforma
    |--------------------------------------------------------------------------
    |
    | Usada no painel admin e no painel app enquanto a organização não tiver
    | identidade visual própria (tarefa 17). Caminhos de imagem são relativos
    | a public/ (ex.: images/logo.svg). Sem logotipo, o nome é exibido.
    |
    */

    'name' => env('PLATFORM_NAME', env('APP_NAME', 'Digital Workday')),

    'logo' => env('PLATFORM_LOGO'),

    'logo_dark' => env('PLATFORM_LOGO_DARK'),

    'favicon' => env('PLATFORM_FAVICON', 'favicon.ico'),

];
