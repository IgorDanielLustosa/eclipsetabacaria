<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Apenas dados estruturais (perfis e permissões). Nenhum usuário ou dado fictício é criado:
     * o primeiro Super Administrador é criado com `php artisan eclipse:create-admin`.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
    }
}
