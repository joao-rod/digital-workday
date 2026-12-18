<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Garante um super administrador da plataforma (config/platform.php → admin).
 *
 * Idempotente: se o e-mail já existir, o usuário é promovido e a senha não é
 * tocada. Não usa factories, porque o Faker não é instalado em produção.
 */
class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{name: string, email: string, password: ?string} $admin */
        $admin = config('platform.admin');

        $user = User::query()->where('email', $admin['email'])->first();

        if ($user !== null) {
            if (! $user->is_platform_admin) {
                $user->forceFill(['is_platform_admin' => true])->save();
            }

            $this->command?->info("Super administrador {$admin['email']} já existe; senha mantida.");

            return;
        }

        $password = filled($admin['password']) ? $admin['password'] : $this->fallbackPassword();

        User::query()->forceCreate([
            'name' => $admin['name'],
            'email' => $admin['email'],
            'password' => $password,
            'email_verified_at' => now(),
            'is_platform_admin' => true,
        ]);

        $this->command?->info("Super administrador {$admin['email']} criado.");

        if (blank($admin['password'])) {
            $this->command?->warn("Senha inicial: {$password} (troque-a no perfil após o primeiro acesso).");
        }
    }

    private function fallbackPassword(): string
    {
        return app()->isProduction() ? Str::password(20) : 'password';
    }
}
