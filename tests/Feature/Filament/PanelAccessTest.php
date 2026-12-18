<?php

use App\Models\User;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

dataset('painéis', ['admin', 'app']);

it('redireciona o visitante para o login do painel', function (string $panel) {
    $this->get("/{$panel}")->assertRedirect("/{$panel}/login");
})->with('painéis');

it('exibe login e recuperação de senha em pt_BR', function (string $panel) {
    $this->get("/{$panel}/login")
        ->assertOk()
        ->assertSee('Faça login');

    $this->get("/{$panel}/password-reset/request")
        ->assertOk();
})->with('painéis');

it('envia o e-mail de recuperação de senha', function (string $panel) {
    Notification::fake();
    $user = User::factory()->platformAdmin()->create();

    Filament::setCurrentPanel(Filament::getPanel($panel));

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $user->email])
        ->call('request');

    Notification::assertSentTo($user, ResetPassword::class);
})->with('painéis');

it('não envia recuperação de senha do painel admin para usuário comum', function () {
    Notification::fake();
    $user = User::factory()->create();

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $user->email])
        ->call('request');

    Notification::assertNothingSent();
});

it('exibe a página de perfil para o usuário autenticado', function (string $panel) {
    $user = User::factory()->platformAdmin()->create();

    $this->actingAs($user)
        ->get("/{$panel}/profile")
        ->assertOk();
})->with('painéis');

it('bloqueia o painel admin para usuário comum', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

it('libera o painel admin para super administrador', function () {
    $this->actingAs(User::factory()->platformAdmin()->create())
        ->get('/admin')
        ->assertOk();
});

it('libera o painel app para usuário autenticado (provisório até a tarefa 05)', function () {
    $this->actingAs(User::factory()->create())
        ->get('/app')
        ->assertOk();
});

it('usa o nome da plataforma definido em config', function () {
    config(['platform.name' => 'Plataforma Teste']);

    $this->get('/app/login')->assertSee('Plataforma Teste');
});
