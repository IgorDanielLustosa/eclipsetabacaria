<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\SafeMail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    public const SENT = 'Se o e-mail estiver cadastrado, enviaremos um link para redefinir a senha.';

    public function __construct(private AuditLogger $audit) {}

    public function request(): Response
    {
        $meta = ['title' => 'Recuperar senha | ECLIPSE', 'description' => 'Recuperação de senha.'];

        return Inertia::render('Auth/ForgotPassword', ['meta' => $meta])->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = mb_strtolower(trim($data['email']));
        $status = SafeMail::run(fn () => Password::sendResetLink(['email' => $email]), 'password_reset');
        $user = User::query()->where('email', $email)->first();
        $this->audit->log('auth.password_reset_requested', 'auth', ['user' => null, 'entity_type' => $user ? 'User' : null,
            'entity_id' => $user?->id, 'result' => $status === Password::RESET_LINK_SENT ? 'success' : 'failure',
            'metadata' => ['email_hash' => hash('sha256', $email)]]);

        return back()->with('success', self::SENT); // mesma resposta sempre
    }

    public function edit(Request $request, string $token): Response
    {
        $meta = ['title' => 'Nova senha | ECLIPSE', 'description' => 'Redefinição de senha.'];

        return Inertia::render('Auth/ResetPassword', ['token' => $token, 'email' => (string) $request->query('email'), 'meta' => $meta])
            ->withViewData(['meta' => $meta, 'noindex' => true]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'max:128', PasswordRule::min(10)->letters()->mixedCase()->numbers()],
        ]);

        $status = Password::reset(
            ['email' => mb_strtolower($data['email']), 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation'), 'token' => $data['token']],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete(); // revoga sessões ativas
                event(new PasswordReset($user));
                $this->audit->log('auth.password_reset', 'auth', ['user' => $user, 'entity' => $user, 'critical' => true]);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Link inválido ou expirado. Solicite uma nova redefinição.']);
        }

        return redirect()->route('login')->with('success', 'Senha redefinida. Entre com a nova senha.');
    }
}
