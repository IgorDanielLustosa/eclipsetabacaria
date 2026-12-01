<?php

namespace App\Http\Controllers\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * Funções e matriz de permissões. Perfis de sistema são somente leitura (definidos no
 * PermissionCatalog/seeder); perfis personalizados podem ser criados e editados.
 */
class RoleController extends AdminController
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): Response
    {
        $this->requirePermission('roles.view');

        return $this->page('Admin/Roles', [
            'roles' => Role::query()->with('permissions:id,key')->orderByDesc('level')->get()->map(fn ($r) => [
                'id' => $r->id, 'slug' => $r->slug, 'name' => $r->name, 'level' => $r->level, 'is_system' => $r->is_system,
                'store_scoped' => $r->store_scoped, 'permissions' => $r->slug === 'super_admin' ? ['*'] : $r->permissions->pluck('key'),
            ]),
            'permissions' => Permission::query()->orderBy('module')->orderBy('key')->get(['key', 'module', 'description']),
            'canManage' => $this->user()->isSuperAdmin() && $this->can('roles.manage'),
        ], 'Funções e permissões');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage();
        $data = $this->validated($request);
        $role = Role::query()->create([
            'slug' => Str::slug($data['name'], '_').'_'.Str::lower(Str::random(4)), 'name' => $data['name'],
            'level' => $data['level'], 'store_scoped' => true,
        ]);
        $role->permissions()->sync(Permission::query()->whereIn('key', $data['permissions'])->pluck('id'));
        $this->audit->log('roles.created', 'roles', ['entity' => $role, 'critical' => true,
            'new' => ['name' => $role->name, 'level' => $role->level, 'permissions' => $data['permissions']]]);

        return back()->with('success', 'Função criada.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeManage();
        abort_if($role->is_system, 403, 'Funções de sistema não podem ser alteradas pela interface.');
        $data = $this->validated($request);
        $before = $role->permissions()->pluck('key')->all();
        $role->update(['name' => $data['name'], 'level' => $data['level']]);
        $role->permissions()->sync(Permission::query()->whereIn('key', $data['permissions'])->pluck('id'));
        $this->audit->log('roles.permissions_changed', 'roles', ['entity' => $role, 'critical' => true,
            'old' => ['permissions' => $before], 'new' => ['permissions' => $data['permissions']]]);

        return back()->with('success', 'Função atualizada.');
    }

    private function authorizeManage(): void
    {
        abort_unless($this->user()->isSuperAdmin() && $this->can('roles.manage'), 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'level' => ['required', 'integer', 'min:11', 'max:79'], // abaixo de Proprietário e acima de Cliente
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'key'), Rule::notIn(['catalog.view', 'shop.purchase'])],
        ]);
    }
}
