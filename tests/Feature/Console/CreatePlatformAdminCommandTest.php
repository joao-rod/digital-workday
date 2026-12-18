<?php

use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Support\Facades\Hash;

it('cria um super administrador', function () {
    $this->artisan('platform:create-admin', ['--name' => 'Admin', '--email' => 'admin@example.com'])
        ->expectsQuestion('Senha', 'senha-forte-123')
        ->assertSuccessful();

    $user = User::query()->where('email', 'admin@example.com')->sole();

    expect($user->is_platform_admin)->toBeTrue()
        ->and(Hash::check('senha-forte-123', $user->password))->toBeTrue();
});

it('promove um usuário existente após confirmação', function () {
    $user = User::factory()->create(['email' => 'existente@example.com']);

    $this->artisan('platform:create-admin', ['--email' => 'existente@example.com'])
        ->expectsConfirmation('Já existe um usuário com o e-mail existente@example.com. Promover a super administrador?', 'yes')
        ->assertSuccessful();

    expect($user->refresh()->is_platform_admin)->toBeTrue();
});

it('não promove sem confirmação', function () {
    $user = User::factory()->create(['email' => 'existente@example.com']);

    $this->artisan('platform:create-admin', ['--email' => 'existente@example.com'])
        ->expectsConfirmation('Já existe um usuário com o e-mail existente@example.com. Promover a super administrador?', 'no')
        ->assertFailed();

    expect($user->refresh()->is_platform_admin)->toBeFalse();
});

it('rejeita e-mail inválido', function () {
    $this->artisan('platform:create-admin', ['--email' => 'invalido'])
        ->assertFailed();

    expect(User::query()->count())->toBe(0);
});

it('não permite definir is_platform_admin por mass assignment', function () {
    expect(fn () => new User(['name' => 'X', 'email' => 'x@example.com', 'password' => 'x', 'is_platform_admin' => true]))
        ->toThrow(MassAssignmentException::class);
});
