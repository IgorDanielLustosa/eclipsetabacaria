<?php

namespace App\Notifications;

use App\Mail\EclipseMail;
use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;

/** Token aleatório, armazenado com hash, de uso único e validade curta (config auth.passwords). */
class ResetPassword extends BaseResetPassword
{
    public function toMail($notifiable): EclipseMail
    {
        return (new EclipseMail(
            subjectLine: 'Redefinição de senha — ECLIPSE',
            title: 'Redefinir sua senha',
            lines: ['Recebemos um pedido para redefinir a senha da sua conta.'],
            actionText: 'Redefinir senha',
            actionUrl: $this->resetUrl($notifiable),
            outro: [
                'O link expira em '.config('auth.passwords.users.expire', 60).' minutos e só pode ser usado uma vez.',
                'Se você não pediu a redefinição, ignore esta mensagem; sua senha continua a mesma.',
            ],
        ))->to($notifiable->getEmailForPasswordReset());
    }
}
