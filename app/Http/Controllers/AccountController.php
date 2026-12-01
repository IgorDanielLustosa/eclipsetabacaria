<?php

namespace App\Http\Controllers;

use App\Models\CustomerAddress;
use App\Models\DeliveryZone;
use App\Rules\Cpf;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Perfil do próprio usuário. Data de nascimento, e-mail, perfil e status não são editáveis aqui. */
class AccountController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        $meta = ['title' => 'Minha conta | ECLIPSE', 'description' => ''];

        return Inertia::render('Account/Edit', [
            'profile' => ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone,
                'birthdate' => $user->birthdate?->format('d/m/Y'), 'cpf' => Cpf::mask($user->cpf), 'mfa' => $user->hasMfa(), 'is_staff' => $user->isStaff(),
                'is_customer' => $user->isCustomer()],
            'addresses' => $user->isCustomer() ? $user->addresses()->with('zone:id,name')->get()->map(fn ($a) => [
                'id' => $a->id, 'label' => $a->label, 'street' => $a->street, 'number' => $a->number, 'complement' => $a->complement,
                'reference' => $a->reference, 'zip' => $a->zip, 'zone_id' => $a->delivery_zone_id, 'zone' => $a->zone?->name, 'is_default' => $a->is_default,
            ]) : [],
            'zones' => $user->isCustomer() ? DeliveryZone::query()->where('active', true)->whereHas('store', fn ($q) => $q->where('active', true))->ordered()->get(['id', 'name']) : [],
            'recoveryCodes' => session('recovery_codes'),
            'meta' => $meta,
        ])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120', 'regex:/^[\pL\s\'.-]+$/u'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9()+ -]{10,20}$/'],
        ]);
        $request->user()->update($data);

        return back()->with('success', 'Dados atualizados.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'max:128', Password::min(10)->letters()->mixedCase()->numbers()],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $data['password']])->save();
        // Encerra as demais sessões do usuário.
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();
        $this->audit->log('auth.password_changed', 'auth', ['entity' => $user, 'critical' => true]);

        return back()->with('success', 'Senha alterada. As outras sessões foram encerradas.');
    }

    public function logoutOtherSessions(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        Auth::logoutOtherDevices($request->input('password'));
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        $this->audit->log('auth.sessions_revoked', 'auth', ['entity' => $request->user()]);

        return back()->with('success', 'Sessões em outros dispositivos encerradas.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isCustomer(), 403);
        $data = $this->validateAddress($request);
        abort_if($request->user()->addresses()->count() >= 10, 422, 'Limite de 10 endereços.');
        $address = $request->user()->addresses()->create($data);
        $this->syncDefault($address);

        return back()->with('success', 'Endereço salvo.');
    }

    public function updateAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->update($this->validateAddress($request));
        $this->syncDefault($address);

        return back()->with('success', 'Endereço atualizado.');
    }

    public function destroyAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->delete();

        return back()->with('success', 'Endereço removido.');
    }

    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:40'],
            'delivery_zone_id' => ['required', 'uuid', fn ($a, $v, $fail) => DeliveryZone::query()->whereKey($v)->where('active', true)->exists() ?: $fail('Selecione um bairro atendido.')],
            'street' => ['required', 'string', 'max:160'],
            'number' => ['required', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:120'],
            'zip' => ['nullable', 'string', 'regex:/^\d{5}-?\d{3}$/'],
            'is_default' => ['boolean'],
        ]);
    }

    private function syncDefault(CustomerAddress $address): void
    {
        if ($address->is_default) {
            CustomerAddress::query()->where('user_id', $address->user_id)->whereKeyNot($address->id)->update(['is_default' => false]);
        }
    }
}
