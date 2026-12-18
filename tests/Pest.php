<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configuração do Pest
|--------------------------------------------------------------------------
|
| Testes de Feature sobem a aplicação e recriam o banco (SQLite em memória,
| ver phpunit.xml) a cada teste. Testes de Unit e Arch não usam a aplicação.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
