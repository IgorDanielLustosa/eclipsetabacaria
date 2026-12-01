<?php

namespace App\Enums;

enum Fulfillment: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    public function label(): string
    {
        return $this === self::Delivery ? 'Entrega' : 'Retirada no local';
    }
}
