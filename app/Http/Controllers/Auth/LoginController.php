<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 900;

    public function __construct(private AuditLogger $audit) {}

    public function create(): Response
    {
        $meta = ['title' => 'Entrar | ECLIPSE', 'description' => 'Acesse sua conta ECLIPSE.'];

        return Inertia::render('Auth/Login', ['meta' => $meta])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $email = Str::lower(trim($credentials['email']));

        // Força bruta / credential stuffing: limite por conta (e-mail+IP). O limite por IP fica na rota.
        $key = 'login:'.hash('sha256', $email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));
            $this->audit->log('auth.lockout', 'auth', ['user' => null, 'result' => 'denied', 'critical' => true,
                'metadata' => ['email_hash' => hash('sha256', $email)]]);
            throw ValidationException::withMessages([
                'email' => 'Muitas tentativas. Tente novamente em '.ceil(RateLimiter::availableIn($key) / 60).' minuto(s).',
            ]);
        }

        $user = User::query()->where('email', $email)->first();
        // Hash sempre verificado (mesmo sem usuário) para não revelar a existência da conta pelo tempo de resposta.
        $valid = Hash::check($credentials['password'], $user?->password ?? Hash::make(Str::random(32)));

        if (! $user || ! $valid) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $this->audit->log('auth.login_failed', 'auth', ['user' => null, 'result' => 'failure',
                'entity_type' => $user ? 'User' : null, 'entity_id' => $user?->id,
                'metadata' => ['email_hash' => hash('sha256', $email)]]);
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }

        if ($user->status !== AccountStatus::Active) {
            $this->audit->log('auth.login_blocked', 'auth', ['user' => $user, 'entity' => $user, 'result' => 'denied',
                'description' => 'Login recusado: conta '.$user->status->value]);
            throw ValidationException::withMessages(['email' => $user->status->loginMessage()])
                ->errorBag('default');
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        if (Hash::needsRehash($user->password)) { // migra hashes antigos para Argon2id
            $user->forceFill(['password' => $credentials['password']])->saveQuietly();
        }
        $request->session()->regenerate(); // evita fixação de sessão
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $this->audit->log('auth.login', 'auth', ['user' => $user, 'entity' => $user, 'metadata' => ['remember' => $request->boolean('remember')]]);

        return redirect()->intended($user->isStaff() ? route('admin.index') : route('catalog.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            $this->audit->log('auth.logout', 'auth', ['user' => $user, 'entity' => $user]);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
