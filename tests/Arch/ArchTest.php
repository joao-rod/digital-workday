<?php

arch('código sem funções de debug')
    ->preset()->php();

arch('código sem funções inseguras')
    ->preset()->security();

arch('convenções do Laravel')
    ->preset()->laravel();

arch('motor de cálculo é PHP puro (sem Eloquent nem facades)')
    ->expect('App\Domain\Calculation')
    ->not->toUse([
        'Illuminate\Database',
        'Illuminate\Support\Facades',
    ]);
