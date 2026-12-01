<?php

namespace Tests\Feature;

use App\Mail\EclipseMail;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function placeOrder(): Order
    {
        $customer = $this->customer(['email' => 'cliente@exemplo.com']);
        $p = $this->product(['name' => 'Isqueiro', 'price' => 25]);
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 2]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix'])->assertRedirect();

        return Order::sole();
    }

    public function test_order_confirmation_is_sent_to_customer_with_store_copy(): void
    {
        Mail::fake();
        config(['mail.store_copy' => 'loja@exemplo.com']);
        $order = $this->placeOrder();

        Mail::assertSent(EclipseMail::class, fn (EclipseMail $m) => $m->hasTo('cliente@exemplo.com')
            && $m->subjectLine === "Recebemos seu pedido #{$order->id} — ECLIPSE");
        Mail::assertSent(EclipseMail::class, fn (EclipseMail $m) => $m->hasTo('loja@exemplo.com')
            && str_contains($m->subjectLine, "Novo pedido #{$order->id}"));
    }

    public function test_no_store_copy_when_not_configured(): void
    {
        Mail::fake();
        config(['mail.store_copy' => null]);
        $this->placeOrder();
        Mail::assertSentCount(1);
    }

    public function test_contact_form_sends_receipt_and_store_copy(): void
    {
        Mail::fake();
        config(['mail.store_copy' => 'loja@exemplo.com']);
        $this->post('/contato', ['name' => 'Ana Lima', 'email' => 'ana@exemplo.com', 'message' => 'Gostaria de saber o horário.'])->assertSessionHasNoErrors();
        Mail::assertSent(EclipseMail::class, fn (EclipseMail $m) => $m->hasTo('ana@exemplo.com'));
        Mail::assertSent(EclipseMail::class, fn (EclipseMail $m) => $m->hasTo('loja@exemplo.com') && $m->hasReplyTo('ana@exemplo.com'));
    }

    public function test_template_renders_brand_and_escapes_user_content(): void
    {
        $html = (new EclipseMail(subjectLine: 'S', title: 'Recebemos seu pedido #123', lines: ['<script>x</script>'],
            actionText: 'Acompanhar', actionUrl: 'https://eclipsetabacaria.com.br/meus-pedidos/abc'))->render();
        $this->assertStringContainsString('ECLIPSE', $html);
        $this->assertStringContainsString('eclipse-emblem-email.png', $html);
        $this->assertStringContainsString('Recebemos seu pedido #123', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html);
    }

    public function test_smtp_failure_never_breaks_the_site(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);
        Log::spy();

        $order = $this->placeOrder(); // pedido criado e redirecionado normalmente
        $this->assertNotNull($order);
        $this->post('/contato', ['name' => 'Ana Lima', 'email' => 'ana@exemplo.com', 'message' => 'Mensagem de teste longa.'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->post('/cadastro', [
            'name' => 'Novo Cliente', 'cpf' => '111.444.777-35', 'email' => 'novo@exemplo.com', 'phone' => '(61) 99999-0000', 'birthdate' => '1990-01-01',
            'password' => 'SenhaForte123', 'password_confirmation' => 'SenhaForte123', 'age_confirmation' => '1', 'terms' => '1', 'privacy' => '1',
        ])->assertRedirect('/entrar');

        Log::shouldHaveReceived('error')->withArgs(fn ($msg) => $msg === 'mail.failed')->atLeast()->once();
    }
}
