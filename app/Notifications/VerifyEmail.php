<?php

namespace App\Notifications;

use App\Mail\EclipseMail;
use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;

/** Link assinado e com validade (config auth.verification.expire) para confirmar o e-mail. */
class VerifyEmail extends BaseVerifyEmail
{
    public function toMail($notifiable): EclipseMail
    {
        return (new EclipseMail(
            subjectLine: 'Confirme seu e-mail — ECLIPSE',
            title: 'Bem-vindo(a) à ECLIPSE!',
            lines: [
                'Recebemos o seu cadastro. Para ativar sua conta, confirme seu e-mail no botão abaixo.',
                'Depois de confirmar, entre com seu e-mail e senha para acessar o catálogo exclusivo.',
            ],
            actionText: 'Confirmar e-mail',
            actionUrl: $this->verificationUrl($notifiable),
            outro: ['O link expira em '.config('auth.verification.expire', 60).' minutos.', 'Se você não criou esta conta, ignore esta mensagem.'],
            preheader: 'Confirme seu e-mail para ativar a conta.',
        ))->to($notifiable->getEmailForVerification());
    }
}
