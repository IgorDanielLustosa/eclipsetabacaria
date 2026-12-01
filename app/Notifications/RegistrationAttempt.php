<?php

namespace App\Notifications;

use App\Mail\EclipseMail;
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

    public function toMail(object $notifiable): EclipseMail
    {
        return (new EclipseMail(
            subjectLine: 'Tentativa de cadastro com seu e-mail — ECLIPSE',
            title: 'Este e-mail já tem cadastro',
            lines: ['Alguém tentou criar uma conta na ECLIPSE usando este e-mail, que já está cadastrado.'],
            actionText: 'Entrar na minha conta',
            actionUrl: route('login'),
            outro: ['Se esqueceu a senha, use "Esqueci minha senha" na tela de login. Se não foi você, ignore esta mensagem.'],
        ))->to($notifiable->email);
    }
}
