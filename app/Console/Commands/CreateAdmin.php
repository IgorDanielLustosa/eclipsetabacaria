<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Cria (ou promove) um administrador.
 *
 * A Hostinger desativa exec/proc_open, então não há entrada de senha oculta no terminal.
 * Por isso a senha é gerada aleatoriamente e exibida uma única vez, ou lida da entrada
 * padrão com --password-stdin (ex.: read -rs P; printf '%s' "$P" | php artisan ...).
 */
class CreateAdmin extends Command
{
    protected $signature = 'eclipse:create-admin {email} {--name=Administrador} {--password-stdin : Lê a senha da entrada padrão}';

    protected $description = 'Cria ou promove uma conta de administrador do painel';

    public function handle(): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $password = $this->option('password-stdin')
            ? rtrim((string) stream_get_contents(STDIN), "\r\n")
            : Str::password(16, symbols: false);

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email:rfc'], 'password' => ['required', 'min:10', 'max:72']],
        );
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $user->name ?: $this->option('name'), 'password' => $password, 'role' => Role::Admin]);
        $user->save();

        $this->info("Administrador pronto: {$email}");
        if (! $this->option('password-stdin')) {
            $this->warn("Senha gerada (exibida apenas agora; troque-a no painel): {$password}");
        }

        return self::SUCCESS;
    }
}
