<?php

namespace App\Enums;

enum AccountStatus: string
{
    case PendingVerification = 'pending_verification';
    case Active = 'active';
    case Suspended = 'suspended';
    case Blocked = 'blocked';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Aguardando verificação de e-mail',
            self::Active => 'Ativa',
            self::Suspended => 'Suspensa',
            self::Blocked => 'Bloqueada',
            self::Disabled => 'Desativada',
        };
    }

    /** Mensagem exibida quando a conta não pode entrar. */
    public function loginMessage(): string
    {
        return match ($this) {
            self::PendingVerification => 'Confirme seu e-mail pelo link que enviamos antes de entrar.',
            self::Suspended => 'Sua conta está suspensa. Entre em contato com a loja.',
            self::Blocked => 'Sua conta está bloqueada. Entre em contato com a loja.',
            self::Disabled => 'Esta conta foi desativada.',
            self::Active => '',
        };
    }
}
