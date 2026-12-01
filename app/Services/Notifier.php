<?php

namespace App\Services;

use App\Mail\EclipseMail;
use App\Models\ContactMessage;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

use function Illuminate\Support\defer;

/**
 * Notificações automáticas por e-mail.
 *
 * O envio acontece DEPOIS de a resposta ser entregue ao cliente (defer), então uma
 * falha ou lentidão do SMTP nunca trava nem quebra o site: o erro é apenas registrado
 * no log (sem conteúdo do e-mail nem dados sensíveis).
 */
class Notifier
{
    public function orderPlaced(Order $order): void
    {
        $order->loadMissing(['items', 'customer', 'store']);
        $customer = $order->customer;
        $items = $order->items->map(fn ($i) => [
            $i->quantity.'× '.$i->product_name.($i->variation_name ? ' — '.$i->variation_name : ''),
            $this->money($i->line_total),
        ])->all();
        if ((float) $order->discount > 0) {
            $items[] = ['Desconto'.($order->coupon_code ? " ({$order->coupon_code})" : ''), '− '.$this->money($order->discount)];
        }
        if ($order->fulfillment->value === 'delivery') {
            $items[] = ['Taxa de entrega', $this->money($order->delivery_fee)];
        }
        $items[] = ['Total', $this->money($order->total)];

        $where = $order->fulfillment->value === 'delivery'
            ? 'Entrega em: '.collect([$order->address['street'] ?? null, $order->address['number'] ?? null, $order->address['neighborhood'] ?? null])->filter()->implode(', ')
            : 'Retirada no local: '.($order->store?->address ?: 'endereço da loja').'.';

        $this->send($customer?->email, new EclipseMail(
            subjectLine: "Recebemos seu pedido #{$order->id} — ECLIPSE",
            title: "Recebemos seu pedido #{$order->id}",
            lines: [
                'Olá, '.($customer?->name ? strtok($customer->name, ' ') : 'cliente').'! Recebemos seu pedido e em breve entraremos em contato.',
                $where,
                'Pagamento: '.$order->payment_method->label().' (na entrega ou retirada).',
            ],
            items: $items,
            actionText: 'Acompanhar pedido',
            actionUrl: route('orders.show', $order),
            outro: ['Lembrete: a entrega e a retirada são feitas somente a maiores de 18 anos, com documento com foto.'],
            preheader: "Pedido #{$order->id} recebido — acompanhe pelo site.",
        ), 'order_placed');

        if ($copy = config('mail.store_copy')) {
            $this->send($copy, new EclipseMail(
                subjectLine: "Novo pedido #{$order->id} — {$order->fulfillment->label()} — ".$this->money($order->total),
                title: "Novo pedido #{$order->id}",
                lines: ['Cliente: '.($customer?->name ?? '—').($customer?->phone ? " · {$customer->phone}" : ''), $where, 'Pagamento: '.$order->payment_method->label()],
                items: $items,
                quote: $order->notes,
                actionText: 'Abrir no painel',
                actionUrl: route('admin.orders.show', $order),
            ), 'order_store_copy');
        }
    }

    public function contactReceived(ContactMessage $message): void
    {
        $this->send($message->email, new EclipseMail(
            subjectLine: 'Recebemos sua mensagem — ECLIPSE',
            title: 'Recebemos sua mensagem',
            lines: ['Olá, '.strtok($message->name, ' ').'! Obrigado pelo contato. Responderemos em breve.', 'Cópia da sua mensagem:'],
            quote: $message->message,
            outro: ['Se você não enviou esta mensagem, ignore este e-mail.'],
        ), 'contact_receipt');

        if ($copy = config('mail.store_copy')) {
            $this->send($copy, new EclipseMail(
                subjectLine: 'Nova mensagem do site — '.$message->name,
                title: 'Nova mensagem pelo formulário de contato',
                lines: ['De: '.$message->name.' <'.$message->email.'>'.($message->phone ? ' · '.$message->phone : '')],
                quote: $message->message,
                actionText: 'Abrir mensagens no painel',
                actionUrl: route('admin.messages.index'),
                replyToAddress: $message->email,
            ), 'contact_store_copy');
        }
    }

    /** Envio após a resposta; falhas só geram log. */
    private function send(?string $to, EclipseMail $mail, string $kind): void
    {
        if (! $to) {
            return;
        }
        defer(function () use ($to, $mail, $kind): void {
            try {
                Mail::to($to)->send($mail);
            } catch (\Throwable $e) {
                Log::error('mail.failed', ['kind' => $kind, 'to_hash' => hash('sha256', mb_strtolower($to)), 'error' => $e->getMessage()]);
            }
        });
    }

    private function money(mixed $v): string
    {
        return 'R$ '.number_format((float) $v, 2, ',', '.');
    }
}
