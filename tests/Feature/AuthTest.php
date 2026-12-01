<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_log_in_and_out(): void
    {
        $user = User::factory()->admin()->create();

        $this->post('/auth', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->post('/logout')->assertRedirect('/auth');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_with_generic_message(): void
    {
        $user = User::factory()->admin()->create();

        $this->post('/auth', ['email' => $user->email, 'password' => 'errada123'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha inválidos.']);
        $this->assertGuest();
    }

    public function test_brute_force_is_blocked_after_five_attempts(): void
    {
        $user = User::factory()->admin()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/auth', ['email' => $user->email, 'password' => 'errada123']);
        }
        // Mesmo com a senha correta, a conta fica bloqueada temporariamente.
        $this->post('/auth', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_passwords_are_hashed(): void
    {
        $user = User::factory()->create(['password' => 'SenhaForte123']);
        $this->assertNotSame('SenhaForte123', $user->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $user->getRawOriginal('password'));
    }

    public function test_session_is_regenerated_on_login(): void
    {
        $user = User::factory()->admin()->create();
        $this->startSession();
        $before = session()->getId();
        $this->post('/auth', ['email' => $user->email, 'password' => 'password']);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/auth')->assertRedirect('/admin');
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('eclipse:create-admin', ['email' => 'dono@exemplo.com'])->assertSuccessful();
        $this->assertTrue(User::where('email', 'dono@exemplo.com')->sole()->isAdmin());
    }
}
