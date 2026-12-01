<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\SafeMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationController extends Controller
{
    public const RESENT = 'Se houver uma conta pendente com este e-mail, enviamos um novo link de confirmação.';

    /**
     * Link assinado (URL::temporarySignedRoute) e com validade. A confirmação NÃO inicia sessão:
     * o cliente precisa entrar explicitamente depois.
     */
    public function verify(Request $request, int $id, string $hash, AuditLogger $audit): RedirectResponse
    {
        $user = User::query()->find($id);
        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403, 'Link de verificação inválido.');
        }
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('login')->with('success', 'Seu e-mail já foi confirmado. Entre com seu e-mail e senha.');
        }

        $user->markEmailAsVerified();
        if ($user->status === AccountStatus::PendingVerification) {
            $user->forceFill(['status' => AccountStatus::Active])->save();
        }
        $audit->log('auth.email_verified', 'auth', ['user' => $user, 'entity' => $user]);

        return redirect()->route('login')->with('success', 'E-mail confirmado! Agora entre com seu e-mail e senha.');
    }

    public function notice(): Response
    {
        $meta = ['title' => 'Confirme seu e-mail | ECLIPSE', 'description' => 'Reenvio do link de confirmação.'];

        return Inertia::render('Auth/VerifyEmail', ['meta' => $meta])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::query()->where('email', mb_strtolower(trim($data['email'])))->first();
        if ($user && ! $user->hasVerifiedEmail() && $user->status === AccountStatus::PendingVerification) {
            SafeMail::run(fn () => $user->sendEmailVerificationNotification(), 'verify_email_resend');
        }

        return back()->with('success', self::RESENT); // mesma resposta sempre (sem enumeração)
    }
}
