<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Idempotent: an existing email is promoted and its password left untouched.
 * No factories here, because Faker is a dev dependency.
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
