<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/** Link assinado e com validade (config auth.verification.expire) para confirmar o e-mail. */
class VerifyEmail extends BaseVerifyEmail
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirme seu e-mail — ECLIPSE')
            ->greeting('Olá!')
            ->line('Recebemos o seu cadastro na ECLIPSE Tabacaria e Acessórios.')
            ->action('Confirmar e-mail', $url)
            ->line('O link expira em '.config('auth.verification.expire', 60).' minutos.')
            ->line('Após confirmar, entre com seu e-mail e senha para acessar o catálogo.')
            ->line('Se você não criou esta conta, ignore esta mensagem.');
    }
}
