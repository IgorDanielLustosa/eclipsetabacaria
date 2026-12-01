<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** Token aleatório, armazenado com hash, de uso único e validade curta (config auth.passwords). */
class ResetPassword extends BaseResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Redefinição de senha — ECLIPSE')
            ->line('Recebemos um pedido para redefinir a senha da sua conta.')
            ->action('Redefinir senha', $url)
            ->line('O link expira em '.config('auth.passwords.users.expire', 60).' minutos e só pode ser usado uma vez.')
            ->line('Se você não pediu a redefinição, ignore esta mensagem; sua senha continua a mesma.');
    }
}
