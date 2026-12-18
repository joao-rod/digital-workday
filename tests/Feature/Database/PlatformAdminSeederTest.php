<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    config()->set('platform.admin', [
        'name' => 'Admin Padrão',
        'email' => 'admin@exemplo.test',
        'password' => null,
    ]);
});

it('cria o super administrador padrão pelo DatabaseSeeder', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();

    expect($admin->email)->toBe('admin@exemplo.test')
        ->and($admin->name)->toBe('Admin Padrão')
        ->and($admin->is_platform_admin)->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $admin->password))->toBeTrue();
});

it('usa a senha definida na configuração', function () {
    config()->set('platform.admin.password', 'segredo-forte-123');

    $this->seed(PlatformAdminSeeder::class);

    expect(Hash::check('segredo-forte-123', User::query()->sole()->password))->toBeTrue();
});

it('gera senha aleatória em produção quando nenhuma é definida', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('db:seed', ['--class' => PlatformAdminSeeder::class, '--force' => true])
        ->expectsOutputToContain('Senha inicial:')
        ->assertSuccessful();

    expect(Hash::check('password', User::query()->sole()->password))->toBeFalse();
});

it('é idempotente e não altera a senha de quem já existe', function () {
    $this->seed(PlatformAdminSeeder::class);
    $admin = User::query()->sole();
    $admin->update(['password' => 'senha-trocada-123']);

    $this->seed(PlatformAdminSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(Hash::check('senha-trocada-123', $admin->fresh()->password))->toBeTrue();
});

it('promove um usuário comum que já tenha o e-mail configurado', function () {
    $user = User::factory()->create(['email' => 'admin@exemplo.test']);

    $this->seed(PlatformAdminSeeder::class);

    expect($user->fresh()->is_platform_admin)->toBeTrue();
});
