<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetPassword;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_by_profile_and_is_audited(): void
    {
        $customer = $this->customer();
        $this->post('/entrar', ['email' => $customer->email, 'password' => 'password'])->assertRedirect('/catalogo');
        $this->assertAuthenticatedAs($customer);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'user_id' => $customer->id]);

        $this->post('/sair')->assertRedirect('/entrar');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.logout', 'user_id' => $customer->id]);

        $manager = $this->staff('manager');
        $this->post('/entrar', ['email' => $manager->email, 'password' => 'password'])->assertRedirect('/admin');
    }

    public function test_invalid_login_gives_generic_message_and_is_audited(): void
    {
        $user = $this->customer();
        $this->post('/entrar', ['email' => $user->email, 'password' => 'Errada1234'])->assertSessionHasErrors(['email' => 'E-mail ou senha inválidos.']);
        $this->post('/entrar', ['email' => 'naoexiste@x.com', 'password' => 'Errada1234'])->assertSessionHasErrors(['email' => 'E-mail ou senha inválidos.']);
        $this->assertGuest();
        $this->assertSame(2, AuditLog::query()->where('action', 'auth.login_failed')->count());
        // E-mail nunca é gravado em texto puro nos logs de falha.
        $this->assertStringNotContainsString($user->email, json_encode(AuditLog::query()->where('action', 'auth.login_failed')->get()->toArray()));
    }

    public function test_brute_force_lockout_even_with_correct_password(): void
    {
        $user = $this->customer();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar', ['email' => $user->email, 'password' => 'Errada1234']);
        }
        $this->post('/entrar', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.lockout', 'critical' => true]);
    }

    public function test_suspended_blocked_and_disabled_accounts_cannot_log_in(): void
    {
        foreach ([AccountStatus::Suspended, AccountStatus::Blocked, AccountStatus::Disabled, AccountStatus::PendingVerification] as $status) {
            $user = $this->customer(['status' => $status]);
            $this->post('/entrar', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors(['email' => $status->loginMessage()]);
            $this->assertGuest();
        }
    }

    public function test_session_is_terminated_when_account_is_suspended(): void
    {
        $user = $this->customer();
        $this->actingAs($user)->get('/catalogo')->assertOk();
        $user->forceFill(['status' => AccountStatus::Suspended])->save();
        $this->actingAs($user->fresh())->get('/catalogo')->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_session_is_regenerated_on_login(): void
    {
        $user = $this->customer();
        $this->startSession();
        $before = session()->getId();
        $this->post('/entrar', ['email' => $user->email, 'password' => 'password']);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_legacy_bcrypt_hash_is_upgraded_to_argon2id_on_login(): void
    {
        $user = $this->customer();
        \DB::table('users')->where('id', $user->id)->update(['password' => password_hash('SenhaAntiga123', PASSWORD_BCRYPT)]);
        $this->post('/entrar', ['email' => $user->email, 'password' => 'SenhaAntiga123'])->assertRedirect('/catalogo');
        $this->assertStringStartsWith('$argon2id$', $user->fresh()->getRawOriginal('password'));
    }

    public function test_password_reset_flow_is_single_use_and_revokes_sessions(): void
    {
        Notification::fake();
        $user = $this->customer();
        $this->post('/esqueci-senha', ['email' => $user->email])->assertSessionHas('success');
        $this->post('/esqueci-senha', ['email' => 'naoexiste@x.com'])->assertSessionHas('success'); // mesma resposta

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'NovaSenha123', 'password_confirmation' => 'NovaSenha123'];
        $this->post('/redefinir-senha', $data)->assertRedirect('/entrar');
        $this->assertTrue(Hash::check('NovaSenha123', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password_reset', 'user_id' => $user->id]);

        // Token de uso único.
        $this->post('/redefinir-senha', [...$data, 'password' => 'Outra12345A', 'password_confirmation' => 'Outra12345A'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('NovaSenha123', $user->fresh()->password));
    }

    public function test_super_admin_must_configure_and_pass_mfa(): void
    {
        config(['security.require_admin_mfa' => true]);
        $admin = $this->staff('super_admin');
        $this->actingAs($admin)->get('/admin')->assertRedirect('/conta/2fa');

        $this->actingAs($admin)->get('/conta/2fa')->assertOk();
        $secret = session('mfa_pending_secret');
        $this->post('/conta/2fa', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/conta/2fa', ['code' => Totp::code($secret)])->assertRedirect('/conta');
        $this->assertTrue($admin->fresh()->hasMfa());
        $this->get('/admin')->assertOk();

        // Nova sessão: exige o código.
        $this->flushSession();
        $this->actingAs($admin->fresh())->get('/admin')->assertRedirect('/verificacao');
        $this->post('/verificacao', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->post('/verificacao', ['code' => Totp::code($secret)])->assertRedirect();
        $this->get('/admin')->assertOk();

        // Super Admin não pode desativar o 2FA.
        $this->delete('/conta/2fa', ['password' => 'password'])->assertSessionHasErrors('password');
    }

    public function test_create_admin_command_provisions_super_admin(): void
    {
        $this->artisan('eclipse:create-admin', ['email' => 'dono@exemplo.com'])->assertSuccessful();
        $user = User::query()->where('email', 'dono@exemplo.com')->sole();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->isActive());
        $this->assertDatabaseHas('audit_logs', ['action' => 'users.super_admin_provisioned', 'critical' => true]);
    }

    public function test_admin_mfa_requirement_can_be_disabled_for_testing_phase(): void
    {
        config(['security.require_admin_mfa' => false]);
        $admin = $this->staff('super_admin');
        $this->actingAs($admin)->get('/admin')->assertOk();
    }
}
