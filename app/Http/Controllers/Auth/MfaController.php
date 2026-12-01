<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Verificação em duas etapas (TOTP) para a equipe; obrigatória para o Super Administrador. */
class MfaController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function setup(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasMfa()) {
            return redirect()->route('account.edit');
        }
        $secret = $request->session()->get('mfa_pending_secret') ?? Totp::generateSecret();
        $request->session()->put('mfa_pending_secret', $secret);
        $meta = ['title' => 'Verificação em duas etapas | ECLIPSE', 'description' => ''];

        return Inertia::render('Auth/MfaSetup', [
            'secret' => $secret, 'uri' => Totp::uri($secret, $user->email), 'meta' => $meta,
        ])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = $request->session()->get('mfa_pending_secret');
        if (! $secret || ! Totp::verify($secret, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Código inválido. Confira o horário do celular e tente novamente.']);
        }
        $codes = collect(range(1, 8))->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))->all();
        $user = $request->user();
        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes),
            'mfa_enabled_at' => now(),
        ])->save();
        $request->session()->forget('mfa_pending_secret');
        $request->session()->put('mfa_passed', $user->id);
        $this->audit->log('auth.mfa_enabled', 'auth', ['entity' => $user, 'critical' => true]);

        return redirect()->route('account.edit')->with('recovery_codes', $codes)
            ->with('success', 'Verificação em duas etapas ativada. Guarde os códigos de recuperação.');
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->hasMfa()) {
            return redirect()->route('admin.index');
        }
        $meta = ['title' => 'Código de verificação | ECLIPSE', 'description' => ''];

        return Inertia::render('Auth/MfaChallenge', ['meta' => $meta])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $key = 'mfa:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Muitas tentativas. Aguarde alguns minutos.']);
        }

        $ok = Totp::verify($user->mfa_secret, $data['code']);
        if (! $ok) { // código de recuperação (uso único)
            $codes = $user->mfa_recovery_codes ?? [];
            foreach ($codes as $i => $hash) {
                if (Hash::check(Str::upper(trim($data['code'])), $hash)) {
                    unset($codes[$i]);
                    $user->forceFill(['mfa_recovery_codes' => array_values($codes)])->saveQuietly();
                    $this->audit->log('auth.mfa_recovery_used', 'auth', ['entity' => $user, 'critical' => true]);
                    $ok = true;
                    break;
                }
            }
        }
        if (! $ok) {
            RateLimiter::hit($key, 300);
            $this->audit->log('auth.mfa_failed', 'auth', ['entity' => $user, 'result' => 'failure']);
            throw ValidationException::withMessages(['code' => 'Código inválido.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('mfa_passed', $user->id);
        $this->audit->log('auth.mfa_passed', 'auth', ['entity' => $user]);

        return redirect()->intended(route('admin.index'));
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['password' => ['required', 'current_password']]);
        if (config('security.require_admin_mfa') && $user->isSuperAdmin()) {
            throw ValidationException::withMessages(['password' => 'A verificação em duas etapas é obrigatória para o Super Administrador.']);
        }
        $user->forceFill(['mfa_secret' => null, 'mfa_recovery_codes' => null, 'mfa_enabled_at' => null])->save();
        $this->audit->log('auth.mfa_disabled', 'auth', ['entity' => $user, 'critical' => true]);

        return back()->with('success', 'Verificação em duas etapas desativada.');
    }
}
