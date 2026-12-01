<?php

namespace App\Enums;

/** Pagamento presencial (na entrega ou retirada). Pagamento on-line depende de gateway externo. */
enum PaymentMethod: string
{
    case Pix = 'pix';
    case Cash = 'cash';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Pix => 'Pix na entrega/retirada',
            self::Cash => 'Dinheiro',
            self::Card => 'Cartão na entrega/retirada',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
