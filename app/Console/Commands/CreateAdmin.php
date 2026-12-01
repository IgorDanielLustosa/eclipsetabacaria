<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Cria (ou promove) um Super Administrador. Única forma de criar o primeiro Super Admin:
 * exige acesso ao servidor (SSH). No primeiro acesso ao painel a verificação em duas
 * etapas (2FA) é obrigatória.
 *
 * A Hostinger desativa exec/proc_open, então não há entrada de senha oculta no terminal:
 * a senha é gerada e exibida uma vez, ou lida da entrada padrão com --password-stdin.
 */
class CreateAdmin extends Command
{
    protected $signature = 'eclipse:create-admin {email} {--name=Administrador} {--password-stdin : Lê a senha da entrada padrão}';

    protected $description = 'Cria ou promove um Super Administrador';

    public function handle(AuditLogger $audit): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $password = $this->option('password-stdin')
            ? rtrim((string) stream_get_contents(STDIN), "\r\n")
            : Str::password(18);

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email:rfc'], 'password' => ['required', 'min:12', 'max:128']],
        );
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $user->name ?: $this->option('name'), 'password' => $password]);
        $user->forceFill(['status' => AccountStatus::Active, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $roleId = Role::query()->where('slug', 'super_admin')->value('id');
        if (! $user->roles()->where('roles.id', $roleId)->exists()) {
            $user->roles()->attach($roleId, ['store_id' => null]);
        }
        $audit->log('users.super_admin_provisioned', 'users', ['user' => null, 'entity' => $user, 'critical' => true,
            'description' => 'Super Administrador criado/promovido via linha de comando']);

        $this->info("Super Administrador pronto: {$email}");
        if (! $this->option('password-stdin')) {
            $this->warn("Senha gerada (exibida apenas agora; troque-a em Minha conta): {$password}");
        }
        $this->line('No primeiro acesso ao painel será exigida a configuração da verificação em duas etapas (2FA).');

        return self::SUCCESS;
    }
}
