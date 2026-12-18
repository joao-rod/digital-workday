<?php

arch('código sem funções de debug')
    ->preset()->php();

arch('código sem funções inseguras')
    ->preset()->security();

arch('convenções do Laravel')
    ->preset()->laravel()
    // Filament PanelProviders don't use the ServiceProvider suffix.
    ->ignoring('App\\Providers\\Filament');

arch('motor de cálculo é PHP puro (sem Eloquent nem facades)')
    ->expect('App\Domain\Calculation')
    ->not->toUse([
        'Illuminate\Database',
        'Illuminate\Support\Facades',
    ]);

arch('App\Support não depende do Filament')
    ->expect('App\Support')
    ->not->toUse('Filament');
