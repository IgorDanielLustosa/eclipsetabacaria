<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\RegistrationAttempt;
use App\Rules\Adult;
use App\Services\AuditLogger;
use App\Support\Age;
use App\Support\SafeMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public const SUCCESS = 'Cadastro recebido! Enviamos um link de confirmação para o seu e-mail. Confirme-o e depois entre com seu e-mail e senha.';

    public function create(): Response
    {
        $meta = ['title' => 'Criar conta | ECLIPSE', 'description' => 'Cadastro de clientes maiores de 18 anos.'];

        return Inertia::render('Auth/Register', ['meta' => $meta])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function store(RegisterRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();

        // Defesa em profundidade: recalcula a idade mesmo após a validação.
        if (! Age::isAdult(Age::parse($data['birthdate']))) {
            return back()->withErrors(['birthdate' => Adult::MESSAGE]);
        }

        // Anti-enumeração: mesma resposta para e-mail novo ou já cadastrado.
        if ($existing = User::query()->where('email', $data['email'])->first()) {
            SafeMail::run(fn () => $existing->notify(new RegistrationAttempt), 'registration_attempt');
            $audit->log('auth.register_duplicate', 'auth', ['user' => null, 'entity' => $existing, 'result' => 'failure']);

            return redirect()->route('login')->with('success', self::SUCCESS);
        }

        $user = DB::transaction(function () use ($data) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'password' => $data['password']]);
            // Perfil, status e aceites são definidos exclusivamente pelo servidor.
            $user->forceFill([
                'birthdate' => $data['birthdate'],
                'status' => AccountStatus::PendingVerification,
                'terms_accepted_at' => now(),
                'privacy_accepted_at' => now(),
                'age_confirmed_at' => now(),
            ])->save();
            $user->roles()->attach(Role::query()->where('slug', 'customer')->value('id'), ['store_id' => null]);

            return $user;
        });

        $audit->log('auth.registered', 'auth', ['user' => $user, 'entity' => $user,
            'new' => ['name' => $user->name, 'email' => $user->email, 'status' => $user->status->value, 'role' => 'customer']]);
        SafeMail::run(fn () => $user->sendEmailVerificationNotification(), 'verify_email');

        // Não inicia sessão: o login só é possível após confirmar o e-mail.
        return redirect()->route('login')->with('success', self::SUCCESS);
    }
}
