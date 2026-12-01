<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Notifications\RegistrationAttempt;
use App\Notifications\VerifyEmail;
use App\Rules\Adult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return [
            'name' => 'Ana Souza', 'cpf' => '529.982.247-25', 'email' => 'ana@exemplo.com', 'phone' => '(61) 99999-0000', 'birthdate' => '1995-04-20',
            'password' => 'SenhaForte123', 'password_confirmation' => 'SenhaForte123',
            'age_confirmation' => '1', 'terms' => '1', 'privacy' => '1', ...$override,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    public function test_adult_registers_as_pending_customer_and_receives_verification(): void
    {
        $this->post('/cadastro', $this->payload())->assertRedirect('/entrar')->assertSessionHas('success');
        $this->assertGuest(); // cadastro não inicia sessão

        $user = User::query()->where('email', 'ana@exemplo.com')->sole();
        $this->assertSame(AccountStatus::PendingVerification, $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(['customer'], $user->roles->pluck('slug')->all());
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertStringStartsWith('$argon2id$', $user->getRawOriginal('password'));
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.registered', 'user_id' => $user->id]);
    }

    public static function ages(): array
    {
        return [
            '18 anos completos hoje' => ['2008-06-15', true],
            'mais de 18' => ['1980-01-01', true],
            '17 anos e 364 dias (um dia antes)' => ['2008-06-16', false],
            '17 anos' => ['2009-01-10', false],
            '16 anos' => ['2010-01-10', false],
            'data futura' => ['2030-01-01', false],
            'data inexistente' => ['2001-02-30', false],
            'formato inválido' => ['15/06/2000', false],
            'texto' => ['ontem', false],
            'ano implausível' => ['1850-01-01', false],
        ];
    }

    #[DataProvider('ages')]
    public function test_age_is_enforced_on_the_server(string $birthdate, bool $allowed): void
    {
        $response = $this->post('/cadastro', $this->payload(['birthdate' => $birthdate]));
        if ($allowed) {
            $response->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['email' => 'ana@exemplo.com']);
        } else {
            $response->assertSessionHasErrors('birthdate');
            $this->assertDatabaseMissing('users', ['email' => 'ana@exemplo.com']);
        }
    }

    public function test_minor_with_checkbox_checked_is_blocked_with_clear_message(): void
    {
        $this->post('/cadastro', $this->payload(['birthdate' => '2010-01-01', 'age_confirmation' => '1']))
            ->assertSessionHasErrors(['birthdate' => Adult::MESSAGE]);
        $this->assertSame(0, User::count());
    }

    public function test_adult_without_checkbox_is_blocked(): void
    {
        $this->post('/cadastro', $this->payload(['age_confirmation' => null]))->assertSessionHasErrors('age_confirmation');
        $this->post('/cadastro', $this->payload(['terms' => null]))->assertSessionHasErrors('terms');
        $this->post('/cadastro', $this->payload(['privacy' => null]))->assertSessionHasErrors('privacy');
        $this->assertSame(0, User::count());
    }

    public function test_missing_birthdate_is_blocked(): void
    {
        $this->post('/cadastro', $this->payload(['birthdate' => '']))->assertSessionHasErrors('birthdate');
        $this->post('/cadastro', array_diff_key($this->payload(), ['birthdate' => 1]))->assertSessionHasErrors('birthdate');
    }

    /** Manipulação da requisição: campos extras de idade/perfil/status são ignorados. */
    public function test_http_manipulation_cannot_bypass_age_or_escalate_privileges(): void
    {
        $this->post('/cadastro', $this->payload([
            'birthdate' => '2012-01-01', 'age' => 30, 'is_adult' => true, 'role' => 'super_admin',
        ]))->assertSessionHasErrors('birthdate');

        $this->post('/cadastro', $this->payload([
            'role' => 'super_admin', 'roles' => ['owner'], 'status' => 'active', 'email_verified_at' => now()->toDateTimeString(),
            'permissions' => ['users.manage'],
        ]))->assertSessionHasNoErrors();
        $user = User::query()->where('email', 'ana@exemplo.com')->sole();
        $this->assertSame(['customer'], $user->roles->pluck('slug')->all());
        $this->assertSame(AccountStatus::PendingVerification, $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertFalse($user->isStaff());
    }

    public function test_duplicate_email_gets_same_response_without_enumeration(): void
    {
        $existing = $this->customer(['email' => 'ana@exemplo.com']);
        $this->post('/cadastro', $this->payload())->assertRedirect('/entrar')->assertSessionHas('success');
        $this->assertSame(1, User::count());
        Notification::assertSentTo($existing, RegistrationAttempt::class);
    }

    public function test_weak_password_and_honeypot_are_rejected(): void
    {
        $this->post('/cadastro', $this->payload(['password' => 'fraca', 'password_confirmation' => 'fraca']))->assertSessionHasErrors('password');
        $this->post('/cadastro', $this->payload(['website' => 'http://spam']))->assertSessionHasErrors('website');
        $this->assertSame(0, User::count());
    }

    public function test_email_verification_activates_account_without_logging_in(): void
    {
        $this->post('/cadastro', $this->payload());
        $user = User::query()->where('email', 'ana@exemplo.com')->sole();

        // Antes de verificar: login recusado.
        $this->post('/entrar', ['email' => 'ana@exemplo.com', 'password' => 'SenhaForte123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect('/entrar');
        $this->assertGuest(); // verificação não inicia sessão
        $user->refresh();
        $this->assertSame(AccountStatus::Active, $user->status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.email_verified', 'user_id' => $user->id]);

        // Reutilização do link: idempotente e sem efeitos.
        $this->get($url)->assertRedirect('/entrar');

        $this->post('/entrar', ['email' => 'ana@exemplo.com', 'password' => 'SenhaForte123'])->assertRedirect('/catalogo');
        $this->assertAuthenticatedAs($user);
    }

    public function test_tampered_or_expired_verification_link_is_rejected(): void
    {
        $this->post('/cadastro', $this->payload());
        $user = User::query()->where('email', 'ana@exemplo.com')->sole();
        $this->get("/confirmar-email/{$user->id}/".sha1($user->email))->assertForbidden(); // sem assinatura
        $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($expired)->assertForbidden();
        $wrongHash = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('outro@x.com')]);
        $this->get($wrongHash)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/cadastro', $this->payload(['email' => "a{$i}@exemplo.com"]));
        }
        $this->post('/cadastro', $this->payload(['email' => 'z@exemplo.com']))->assertStatus(429);
    }
}
