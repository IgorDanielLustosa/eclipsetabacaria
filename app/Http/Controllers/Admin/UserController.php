<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Models\Permission;
use App\Models\User;
use App\Models\UserPermission;
use App\Rules\Adult;
use App\Rules\Cpf;
use App\Services\UserAdministration;
use App\Support\PermissionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Response;

class UserController extends AdminController
{
    public function __construct(private UserAdministration $admin) {}

    public function index(Request $request): Response
    {
        $this->requirePermission('users.view', 'customers.view');
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'tipo' => ['nullable', Rule::in(['equipe', 'clientes'])],
            'status' => ['nullable', Rule::enum(AccountStatus::class)],
        ]);
        $store = $this->currentStore();
        $super = $this->user()->isSuperAdmin();
        $type = $f['tipo'] ?? ($this->can('users.view') ? 'equipe' : 'clientes');
        if ($type === 'equipe') {
            $this->requirePermission('users.view');
        } else {
            $this->requirePermission('customers.view');
        }

        $query = User::query()->with('roles')
            ->when($type === 'equipe', fn ($q) => $super
                ? $q->whereHas('roles', fn ($r) => $r->where('slug', '!=', 'customer'))
                : $q->whereHas('roles', fn ($r) => $r->where('role_user.store_id', $store->id)))
            ->when($type === 'clientes', fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('slug', 'customer')))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($t, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->orderBy('name');

        $users = $query->paginate(30)->withQueryString()->through(fn (User $u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'cpf' => Cpf::mask($u->cpf),
            'status' => $u->status->value, 'status_label' => $u->status->label(),
            'roles' => $u->roles->map(fn ($r) => ['slug' => $r->slug, 'name' => $r->name, 'store_id' => $r->pivot->store_id])->values(),
            'last_login_at' => $u->last_login_at?->toIso8601String(), 'mfa' => $u->hasMfa(), 'is_self' => $u->is($this->user()),
        ]);

        return $this->page('Admin/Users', [
            'users' => $users,
            'filters' => ['q' => $f['q'] ?? '', 'tipo' => $type, 'status' => $f['status'] ?? null],
            'assignableRoles' => $this->admin->assignableRoles($this->user(), $store)->where('slug', '!=', 'customer')
                ->map(fn ($r) => ['slug' => $r->slug, 'name' => $r->name, 'level' => $r->level])->values(),
            'permissions' => Permission::query()->orderBy('module')->orderBy('key')->get(['key', 'module', 'description'])
                ->filter(fn ($p) => $this->user()->hasPermission($p->key, $store->id))->values(),
            'statuses' => collect(AccountStatus::cases())->reject(fn ($s) => $s === AccountStatus::PendingVerification)
                ->mapWithKeys(fn ($s) => [$s->value => $s->label()]),
            'abilities' => [
                'create' => $this->can('users.create'), 'update' => $this->can('users.update'), 'suspend' => $this->can('users.suspend'),
                'delete' => $this->can('users.delete'), 'manage' => $this->can('users.manage'), 'super' => $this->user()->isSuperAdmin(),
                'staff' => $this->can('users.view'), 'customers' => $this->can('customers.view'),
                'promote' => $this->admin->canPromote($this->user(), $store),
            ],
            'promotableRoles' => $this->admin->canPromote($this->user(), $store)
                ? $this->admin->promotableRoles($this->user(), $store)->map(fn ($r) => ['slug' => $r->slug, 'name' => $r->name,
                    'permissions' => collect(PermissionCatalog::expand(PermissionCatalog::ROLES[$r->slug][3] ?? []))
                        ->map(fn ($k) => PermissionCatalog::PERMISSIONS[$k][1] ?? $k)->values()])->values()
                : [],
        ], 'Usuários');
    }

    public function overrides(User $user): JsonResponse
    {
        $this->requirePermission('users.manage');
        $this->admin->assertCanManage($this->user(), $user, $this->currentStore());
        $rows = UserPermission::query()->with('permission:id,key')->where('user_id', $user->id)->where('store_id', $this->currentStore()->id)->get();

        return response()->json([
            'grants' => $rows->where('effect', 'grant')->pluck('permission.key')->values(),
            'revokes' => $rows->where('effect', 'revoke')->pluck('permission.key')->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requirePermission('users.create');
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'regex:/^[0-9()+ -]{10,20}$/'],
            'role' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'max:128', Password::min(10)->letters()->mixedCase()->numbers()],
        ]);
        $this->admin->createStaff($this->user(), $this->currentStore(), $data);

        return back()->with('success', 'Usuário criado.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->requirePermission('users.update');
        $this->admin->assertCanManage($this->user(), $user, $this->currentStore());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9()+ -]{10,20}$/'],
            'password' => ['nullable', 'string', 'max:128', Password::min(10)->letters()->mixedCase()->numbers()],
        ]);
        $user->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('success', 'Usuário atualizado.');
    }

    public function roles(Request $request, User $user): RedirectResponse
    {
        $this->requirePermission('users.update');
        $data = $request->validate(['roles' => ['present', 'array', 'max:5'], 'roles.*' => ['string', 'max:40'], 'reason' => ['nullable', 'string', 'max:255']]);
        $this->admin->syncRoles($this->user(), $user, $this->currentStore(), $data['roles'], $data['reason'] ?? null);

        return back()->with('success', 'Perfis atualizados. As sessões do usuário foram encerradas.');
    }

    public function permissions(Request $request, User $user): RedirectResponse
    {
        $this->requirePermission('users.manage');
        $data = $request->validate([
            'grants' => ['present', 'array', 'max:60'], 'grants.*' => ['string', 'max:80'],
            'revokes' => ['present', 'array', 'max:60'], 'revokes.*' => ['string', 'max:80'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $this->admin->syncPermissions($this->user(), $user, $this->currentStore(), $data['grants'], $data['revokes'], $data['reason']);

        return back()->with('success', 'Permissões individuais atualizadas.');
    }

    public function status(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(AccountStatus::class)], 'reason' => ['required', 'string', 'max:255']]);
        $this->admin->setStatus($this->user(), $user, $this->currentStore(), AccountStatus::from($data['status']), $data['reason']);

        return back()->with('success', 'Status da conta atualizado.');
    }

    public function promote(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', 'string', 'max:40'], 'reason' => ['nullable', 'string', 'max:255']]);
        $this->admin->promoteCustomer($this->user(), $user, $this->currentStore(), $data['role'], $data['reason'] ?? null);

        return redirect('/admin/usuarios?tipo=equipe')->with('success', "{$user->name} agora faz parte da equipe.");
    }

    public function birthdate(Request $request, User $user): RedirectResponse
    {
        $rules = ['required', 'string'];
        if ($user->isCustomer()) {
            $rules[] = new Adult; // a correção não pode tornar um cliente menor de idade
        }
        $data = $request->validate(['birthdate' => $rules, 'reason' => ['required', 'string', 'min:10', 'max:255']]);
        $this->admin->changeBirthdate($this->user(), $user, $data['birthdate'], $data['reason']);

        return back()->with('success', 'Data de nascimento corrigida e registrada na auditoria.');
    }
}
