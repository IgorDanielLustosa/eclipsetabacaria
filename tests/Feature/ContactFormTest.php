<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private array $valid = [
        'name' => 'Ana', 'email' => 'ana@exemplo.com', 'phone' => '', 'message' => 'Olá, gostaria de informações.',
    ];

    public function test_valid_message_is_stored(): void
    {
        $this->from('/contato')->post('/contato', $this->valid)
            ->assertRedirect('/contato')->assertSessionHas('success');

        $msg = ContactMessage::sole();
        $this->assertSame('Ana', $msg->name);
        $this->assertNull($msg->phone);
        $this->assertFalse($msg->read);
    }

    public function test_invalid_data_is_rejected(): void
    {
        $cases = [
            ['email' => 'x'],
            ['message' => 'oi'],
            ['message' => str_repeat('a', 2001)],
            ['phone' => 'abc'],
            ['name' => 'A'],
        ];
        foreach ($cases as $override) {
            $this->withoutMiddleware(ThrottleRequests::class)->post('/contato', [...$this->valid, ...$override])->assertSessionHasErrors(array_keys($override));
        }
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post('/contato', [...$this->valid, 'website' => 'http://spam'])->assertSessionHasErrors('website');
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_html_is_stored_as_text_not_executed(): void
    {
        $this->post('/contato', [...$this->valid, 'message' => '<script>alert(1)</script> mensagem']);
        // Armazenado literalmente; o React escapa ao renderizar (sem dangerouslySetInnerHTML).
        $this->assertSame('<script>alert(1)</script> mensagem', ContactMessage::sole()->message);
    }

    public function test_contact_form_is_rate_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/contato', $this->valid)->assertRedirect();
        }
        $this->post('/contato', $this->valid)->assertStatus(429);
        $this->assertSame(3, ContactMessage::count());
    }
}
