<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Enviado ao dono de um e-mail já cadastrado quando alguém tenta cadastrá-lo de novo.
 * Permite responder ao formulário de cadastro sempre da mesma forma (sem enumeração de contas).
 */
class RegistrationAttempt extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tentativa de cadastro com seu e-mail — ECLIPSE')
            ->line('Alguém tentou criar uma conta na ECLIPSE usando este e-mail, que já está cadastrado.')
            ->action('Entrar na minha conta', route('login'))
            ->line('Se esqueceu a senha, use a opção "Esqueci minha senha" na tela de login. Se não foi você, ignore esta mensagem.');
    }
}
