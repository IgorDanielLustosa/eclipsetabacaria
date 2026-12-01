<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case ReadyForPickup = 'ready_for_pickup';
    case AwaitingCourier = 'awaiting_courier';
    case CourierAssigned = 'courier_assigned';
    case Collected = 'collected';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case PickedUp = 'picked_up';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando confirmação',
            self::Confirmed => 'Confirmado',
            self::Preparing => 'Em preparação',
            self::ReadyForPickup => 'Pronto para retirada',
            self::AwaitingCourier => 'Aguardando entregador',
            self::CourierAssigned => 'Entregador atribuído',
            self::Collected => 'Pedido coletado',
            self::InTransit => 'Em trânsito',
            self::Delivered => 'Entregue',
            self::PickedUp => 'Retirado pelo cliente',
            self::Cancelled => 'Cancelado',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::PickedUp, self::Cancelled], true);
    }

    public function isCancellable(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::Preparing], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
