<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Regras anti-escalada de privilégios:
 *  - ninguém altera o próprio perfil, permissões ou status;
 *  - só se gerencia quem tem nível hierárquico menor na mesma loja;
 *  - só se atribui papel de nível menor que o próprio;
 *  - só se concede permissão que o próprio ator possui;
 *  - Super Administrador só é atribuído por outro Super Administrador;
 *  - clientes (globais) só são geridos pelo Super Administrador.
 */
class UserAdministration
{
    public function __construct(private AuditLogger $audit) {}

    public function assertCanManage(User $actor, User $target, Store $store): void
    {
        if ($actor->is($target)) {
            throw new AuthorizationException('Você não pode alterar o próprio acesso.');
        }
        if ($actor->isSuperAdmin()) {
            return;
        }
        if ($target->isSuperAdmin() || ($target->isCustomer() && ! $target->isStaff())) {
            throw new AuthorizationException('Sem permissão para gerenciar este usuário.');
        }
        $targetInStore = $target->roleAssignments()->contains(fn ($r) => $r->pivot->store_id === $store->id);
        if (! $targetInStore || $actor->levelIn($store->id) <= $target->levelIn($store->id)) {
            throw new AuthorizationException('Você só pode gerenciar usuários de nível inferior ao seu nesta loja.');
        }
    }

    /** Papéis que o ator pode atribuir na loja. */
    public function assignableRoles(User $actor, Store $store): Collection
    {
        $level = $actor->isSuperAdmin() ? 101 : $actor->levelIn($store->id);

        return Role::query()->where('level', '<', $level)
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('store_scoped', true))
            ->where('slug', '!=', 'customer')
            ->orderByDesc('level')->get();
    }

    public function createStaff(User $actor, Store $store, array $data): User
    {
        $role = $this->assignableRoles($actor, $store)->firstWhere('slug', $data['role']);
        if (! $role || $role->slug === 'customer') {
            throw ValidationException::withMessages(['role' => 'Perfil não permitido.']);
        }

        return DB::transaction(function () use ($store, $data, $role) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => $data['password']]);
            $user->forceFill(['status' => AccountStatus::Active, 'email_verified_at' => now()])->save();
            $user->roles()->attach($role->id, ['store_id' => $role->store_scoped ? $store->id : null]);
            $this->audit->log('users.role_assigned', 'users', ['entity' => $user, 'store_id' => $store->id, 'critical' => true,
                'new' => ['role' => $role->slug, 'store_id' => $role->store_scoped ? $store->id : null]]);

            return $user;
        });
    }

    /** Substitui os papéis do usuário NA LOJA ATIVA (papéis de outras lojas não são tocados). */
    public function syncRoles(User $actor, User $target, Store $store, array $slugs, ?string $reason): void
    {
        $this->assertCanManage($actor, $target, $store);
        $allowed = $this->assignableRoles($actor, $store)->keyBy('slug');
        $roles = collect($slugs)->unique()->map(fn ($s) => $allowed[$s] ?? throw ValidationException::withMessages(['roles' => "Perfil não permitido: {$s}."]));
        if ($roles->contains('slug', 'customer')) {
            throw ValidationException::withMessages(['roles' => 'O perfil Cliente é atribuído apenas pelo cadastro público.']);
        }

        DB::transaction(function () use ($target, $store, $roles, $reason, $actor) {
            $before = $target->roleAssignments()->map(fn ($r) => $r->slug.'@'.($r->pivot->store_id ?? 'global'))->values()->all();
            $editable = $target->roles()->where(fn ($q) => $q->where('role_user.store_id', $store->id)
                ->when($actor->isSuperAdmin(), fn ($w) => $w->orWhere('roles.slug', 'super_admin')))->pluck('roles.id');
            DB::table('role_user')->where('user_id', $target->id)->whereIn('role_id', $editable)
                ->where(fn ($q) => $q->where('store_id', $store->id)->orWhereNull('store_id'))
                ->whereIn('role_id', Role::query()->where('slug', '!=', 'customer')->pluck('id'))->delete();
            foreach ($roles as $role) {
                $target->roles()->attach($role->id, ['store_id' => $role->store_scoped ? $store->id : null]);
            }
            $target->flushPermissionCache();
            $after = $target->roleAssignments()->map(fn ($r) => $r->slug.'@'.($r->pivot->store_id ?? 'global'))->values()->all();
            DB::table('sessions')->where('user_id', $target->id)->delete(); // força novo login com o novo acesso
            $this->audit->log('users.roles_changed', 'users', ['entity' => $target, 'store_id' => $store->id, 'critical' => true,
                'old' => ['roles' => $before], 'new' => ['roles' => $after], 'reason' => $reason]);
        });
    }

    /** Exceções individuais de permissão na loja ativa. */
    public function syncPermissions(User $actor, User $target, Store $store, array $grants, array $revokes, ?string $reason): void
    {
        $this->assertCanManage($actor, $target, $store);
        $grants = array_values(array_unique($grants));
        $revokes = array_values(array_diff(array_unique($revokes), $grants));
        $known = Permission::query()->pluck('id', 'key');
        foreach ([...$grants, ...$revokes] as $key) {
            if (! isset($known[$key])) {
                throw ValidationException::withMessages(['permissions' => "Permissão desconhecida: {$key}."]);
            }
            // Não se concede (nem se retira) o que o próprio ator não possui.
            if (! $actor->hasPermission($key, $store->id)) {
                throw ValidationException::withMessages(['permissions' => "Você não pode delegar a permissão {$key}."]);
            }
        }

        DB::transaction(function () use ($target, $store, $grants, $revokes, $known, $reason) {
            $query = UserPermission::query()->where('user_id', $target->id)->where('store_id', $store->id);
            $before = (clone $query)->with('permission:id,key')->get()->map(fn ($p) => $p->effect.':'.$p->permission->key)->all();
            (clone $query)->delete();
            foreach (['grant' => $grants, 'revoke' => $revokes] as $effect => $keys) {
                foreach ($keys as $key) {
                    UserPermission::query()->create(['user_id' => $target->id, 'permission_id' => $known[$key], 'store_id' => $store->id, 'effect' => $effect]);
                }
            }
            $after = [...array_map(fn ($k) => "grant:{$k}", $grants), ...array_map(fn ($k) => "revoke:{$k}", $revokes)];
            DB::table('sessions')->where('user_id', $target->id)->delete();
            $this->audit->log('users.permissions_changed', 'users', ['entity' => $target, 'store_id' => $store->id, 'critical' => true,
                'old' => ['permissions' => $before], 'new' => ['permissions' => $after], 'reason' => $reason]);
        });
    }

    public function setStatus(User $actor, User $target, Store $store, AccountStatus $status, string $reason): void
    {
        $this->assertCanManage($actor, $target, $store);
        $perm = $status === AccountStatus::Disabled ? 'users.delete' : 'users.suspend';
        if (! $actor->hasPermission($perm, $store->id)) {
            throw new AuthorizationException('Sem permissão para alterar o status desta conta.');
        }
        if ($status === AccountStatus::PendingVerification) {
            throw ValidationException::withMessages(['status' => 'Status inválido.']);
        }
        $old = $target->status->value;
        $target->forceFill(['status' => $status, 'status_reason' => $reason])->save();
        if ($status !== AccountStatus::Active) {
            DB::table('sessions')->where('user_id', $target->id)->delete(); // encerra sessões imediatamente
        }
        $this->audit->log('users.status_changed', 'users', ['entity' => $target, 'store_id' => $store->id, 'critical' => true,
            'old' => ['status' => $old], 'new' => ['status' => $status->value], 'reason' => $reason]);
    }

    /** Só Super Administrador ou Proprietário da loja ativa promovem clientes. */
    public function canPromote(User $actor, Store $store): bool
    {
        return $actor->isSuperAdmin() || ($actor->hasPermission('users.manage', $store->id)
            && $actor->roleAssignments()->contains(fn ($r) => $r->slug === 'owner' && $r->pivot->store_id === $store->id));
    }

    /** Cargos oferecidos na promoção: estritamente abaixo do nível do ator (nunca Super Administrador). */
    public function promotableRoles(User $actor, Store $store): Collection
    {
        $level = $actor->isSuperAdmin() ? 100 : $actor->levelIn($store->id);

        return $this->assignableRoles($actor, $store)->filter(fn (Role $r) => $r->level < $level && $r->store_scoped)->values();
    }

    /**
     * Converte uma conta de cliente em membro da equipe na loja ativa, mantendo todos os dados
     * (nome, CPF, e-mail, senha, endereços e pedidos). As permissões passam a ser exatamente as do cargo.
     */
    public function promoteCustomer(User $actor, User $target, Store $store, string $roleSlug, ?string $reason): void
    {
        if (! $this->canPromote($actor, $store)) {
            throw new AuthorizationException('Somente o Super Administrador ou o Proprietário podem promover clientes.');
        }
        if ($actor->is($target)) {
            throw new AuthorizationException('Você não pode alterar o próprio acesso.');
        }
        if (! $target->isCustomer() || $target->isStaff()) {
            throw ValidationException::withMessages(['role' => 'Somente contas de cliente podem ser promovidas.']);
        }
        $role = $this->promotableRoles($actor, $store)->firstWhere('slug', $roleSlug);
        if (! $role) {
            throw ValidationException::withMessages(['role' => 'Cargo inexistente ou acima do seu nível.']);
        }

        DB::transaction(function () use ($target, $store, $role, $reason) {
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            $before = $locked->roleAssignments()->map(fn ($r) => $r->slug.'@'.($r->pivot->store_id ?? 'global'))->values()->all();
            $customerRole = Role::query()->where('slug', 'customer')->value('id');
            DB::table('role_user')->where('user_id', $locked->id)->where('role_id', $customerRole)->delete();
            UserPermission::query()->where('user_id', $locked->id)->delete(); // cargo define exatamente as permissões
            $locked->roles()->attach($role->id, ['store_id' => $store->id]);
            $locked->flushPermissionCache();
            $fresh = $locked->fresh();
            $permissions = $fresh->permissionsIn($store->id);
            DB::table('sessions')->where('user_id', $locked->id)->delete(); // novo login com o novo acesso
            $this->audit->log('users.promoted_to_staff', 'users', ['entity' => $locked, 'store_id' => $store->id, 'critical' => true,
                'description' => "Cliente promovido a {$role->name}",
                'old' => ['account_type' => 'cliente', 'roles' => $before],
                'new' => ['account_type' => 'equipe', 'role' => $role->slug, 'store_id' => $store->id, 'permissions' => $permissions],
                'reason' => $reason]);
        });
    }

    /** Correção de data de nascimento: somente Super Administrador, com motivo, auditado. */
    public function changeBirthdate(User $actor, User $target, string $date, string $reason): void
    {
        if (! $actor->isSuperAdmin() || $actor->is($target)) {
            throw new AuthorizationException('Somente o Super Administrador pode corrigir a data de nascimento de outra conta.');
        }
        $target->forceFill(['birthdate' => $date])->save();
        $this->audit->log('users.birthdate_changed', 'users', ['entity' => $target, 'critical' => true, 'reason' => $reason,
            'old' => ['birthdate' => 'x'], 'new' => ['birthdate' => 'x']]);
    }
}
