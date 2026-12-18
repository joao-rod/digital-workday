<?php

arch('código sem funções de debug')
    ->preset()->php();

arch('código sem funções inseguras')
    ->preset()->security();

arch('convenções do Laravel')
    ->preset()->laravel()
    // PanelProviders do Filament seguem a convenção do Filament, não o sufixo ServiceProvider.
    ->ignoring('App\\Providers\\Filament');

arch('motor de cálculo é PHP puro (sem Eloquent nem facades)')
    ->expect('App\Domain\Calculation')
    ->not->toUse([
        'Illuminate\Database',
        'Illuminate\Support\Facades',
    ]);
