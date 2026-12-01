<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-mail com a identidade visual da ECLIPSE (resources/views/emails/message.blade.php).
 * Todo conteúdo é escapado pelo Blade (sem HTML vindo do usuário).
 */
class EclipseMail extends Mailable
{
    use Queueable;

    /**
     * @param  list<string>  $lines
     * @param  list<array{0: string, 1: string}>  $items
     * @param  list<string>  $outro
     */
    public function __construct(
        public string $subjectLine,
        public string $title,
        public array $lines = [],
        public array $items = [],
        public ?string $quote = null,
        public ?string $actionText = null,
        public ?string $actionUrl = null,
        public array $outro = [],
        public ?string $preheader = null,
        public ?string $replyToAddress = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            replyTo: $this->replyToAddress ? [$this->replyToAddress] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.message', with: [
            'title' => $this->title, 'lines' => $this->lines, 'items' => $this->items, 'quote' => $this->quote,
            'actionText' => $this->actionText, 'actionUrl' => $this->actionUrl, 'outro' => $this->outro,
            'preheader' => $this->preheader,
        ]);
    }
}
