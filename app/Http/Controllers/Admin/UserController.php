<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Gestão de contas da equipe (somente administradores).
 * Substitui o cadastro público do Supabase: contas são criadas por um administrador.
 */
class UserController extends Controller
{
    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return back()->with('success', 'Usuário criado.');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $this->guardLastAdmin($request, $user, $data['role'] ?? null);
        $user->update($data);

        return back()->with('success', 'Usuário atualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'Você não pode excluir a própria conta.']);
        }
        $this->guardLastAdmin($request, $user, null);
        $user->delete();

        return back()->with('success', 'Usuário excluído.');
    }

    /** Impede remover o último administrador (o painel ficaria inacessível). */
    private function guardLastAdmin(Request $request, User $user, ?string $newRole): void
    {
        if ($user->isAdmin() && $newRole !== Role::Admin->value
            && User::query()->where('role', Role::Admin->value)->count() <= 1) {
            throw ValidationException::withMessages(['role' => 'É necessário manter ao menos um administrador.']);
        }
    }
}
