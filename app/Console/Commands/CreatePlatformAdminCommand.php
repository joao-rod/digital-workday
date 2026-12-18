<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreatePlatformAdminCommand extends Command
{
    protected $signature = 'platform:create-admin
        {--name= : Nome do administrador}
        {--email= : E-mail de acesso}';

    protected $description = 'Cria um super administrador da plataforma ou promove um usuário existente';

    public function handle(): int
    {
        $email = $this->option('email') ?: text(label: 'E-mail', required: true);

        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email']]);

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            if ($user->is_platform_admin) {
                $this->components->info("{$email} já é super administrador.");

                return self::SUCCESS;
            }

            if (! confirm("Já existe um usuário com o e-mail {$email}. Promover a super administrador?", default: false)) {
                return self::FAILURE;
            }

            $user->forceFill(['is_platform_admin' => true])->save();
            $this->components->info("{$email} agora é super administrador.");

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: text(label: 'Nome', required: true);

        $plainPassword = password(
            label: 'Senha',
            required: true,
            validate: fn (string $value): ?string => Validator::make(
                ['password' => $value],
                ['password' => Password::defaults()],
            )->errors()->first('password') ?: null,
        );

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $plainPassword,
        ]);
        $user->forceFill(['is_platform_admin' => true])->save();

        $this->components->info("Super administrador {$email} criado. Acesse ".url('/admin').'.');

        return self::SUCCESS;
    }
}
