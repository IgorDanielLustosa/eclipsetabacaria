<?php

namespace Database\Seeders;

use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Cria/atualiza permissões e perfis de sistema (idempotente).
 * Permissões de perfis personalizados (is_system = false) não são alteradas.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        foreach (PermissionCatalog::PERMISSIONS as $key => [$module, $description]) {
            DB::table('permissions')->updateOrInsert(['key' => $key], [
                'module' => $module, 'description' => $description, 'updated_at' => $now, 'created_at' => $now,
            ]);
        }
        $ids = DB::table('permissions')->pluck('id', 'key');

        foreach (PermissionCatalog::ROLES as $slug => [$name, $level, $scoped, $perms]) {
            DB::table('roles')->updateOrInsert(['slug' => $slug], [
                'name' => $name, 'level' => $level, 'is_system' => true, 'store_scoped' => $scoped,
                'updated_at' => $now, 'created_at' => $now,
            ]);
            $roleId = DB::table('roles')->where('slug', $slug)->value('id');
            DB::table('permission_role')->where('role_id', $roleId)->delete();
            DB::table('permission_role')->insert(array_map(
                fn ($key) => ['role_id' => $roleId, 'permission_id' => $ids[$key]],
                PermissionCatalog::expand($perms),
            ));
        }
    }
}
