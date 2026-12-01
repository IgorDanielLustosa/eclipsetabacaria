<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Rules\Cpf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CpfRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function payload(array $override = []): array
    {
        return [
            'name' => 'Ana Souza', 'cpf' => '529.982.247-25', 'email' => 'ana@exemplo.com', 'birthdate' => '1995-04-20',
            'password' => 'SenhaForte123', 'password_confirmation' => 'SenhaForte123',
            'age_confirmation' => '1', 'terms' => '1', 'privacy' => '1', ...$override,
        ];
    }

    public static function invalidCpfs(): array
    {
        return [
            'dígito verificador errado' => ['529.982.247-26'],
            'todos iguais' => ['111.111.111-11'],
            'zeros' => ['000.000.000-00'],
            'curto' => ['529.982.247'],
            'longo' => ['529.982.247-255'],
            'com letras' => ['52998224A25'],
            'vazio' => [''],
        ];
    }

    #[DataProvider('invalidCpfs')]
    public function test_invalid_cpf_is_rejected(string $cpf): void
    {
        $this->post('/cadastro', $this->payload(['cpf' => $cpf]))->assertSessionHasErrors('cpf');
        $this->assertSame(0, User::count());
    }

    public function test_valid_cpf_with_or_without_mask_is_stored_as_digits(): void
    {
        $this->post('/cadastro', $this->payload(['cpf' => '52998224725']))->assertSessionHasNoErrors();
        $this->assertSame('52998224725', User::query()->where('email', 'ana@exemplo.com')->value('cpf'));
    }

    public function test_one_account_per_cpf(): void
    {
        $this->post('/cadastro', $this->payload())->assertSessionHasNoErrors();
        $this->post('/cadastro', $this->payload(['email' => 'outra@exemplo.com', 'cpf' => '52998224725']))->assertSessionHasErrors('cpf');
        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.register_duplicate_cpf']);
    }

    public function test_required_fields_and_optional_phone(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // o limite tem teste próprio
        foreach (['cpf', 'name', 'email', 'birthdate'] as $field) {
            $this->post('/cadastro', $this->payload([$field => '']))->assertSessionHasErrors($field);
        }
        $this->post('/cadastro', $this->payload(['name' => 'Ana']))->assertSessionHasErrors('name'); // nome completo
        $this->post('/cadastro', $this->payload(['phone' => '']))->assertSessionHasNoErrors();       // telefone opcional
        $this->assertSame(1, User::count());
    }

    public function test_cpf_is_never_exposed_in_full(): void
    {
        $this->post('/cadastro', $this->payload());
        $user = User::query()->sole();
        $this->assertArrayNotHasKey('cpf', $user->toArray());
        $this->assertStringNotContainsString('52998224725', json_encode(AuditLog::all()->toArray()));
        $this->assertSame('529.***.***-25', Cpf::mask($user->cpf));
    }
}
