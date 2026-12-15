<?php

namespace App\Enums;

use App\Enums\Contracts\HasBadge;

/**
 * Estatus local de una notificación push CoDi (POST /codi/pn).
 */
enum CodiPushStatus: string implements HasBadge
{
    case Sending = 'SENDING';   // insertado localmente, aún sin respuesta de Pey
    case Sent = 'SENT';         // Banxico envió la solicitud de cobro al teléfono
    case Paid = 'PAID';
    case Expired = 'EXPIRED';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Sending => 'Enviando',
            self::Sent => 'Enviada, pendiente de pago',
            self::Paid => 'Pagada',
            self::Expired => 'Expirada',
            self::Failed => 'Error',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-green-100 text-green-800',
            self::Sent => 'bg-blue-100 text-blue-800',
            self::Sending => 'bg-yellow-100 text-yellow-800',
            self::Expired => 'bg-gray-200 text-gray-700',
            self::Failed => 'bg-red-100 text-red-800',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Sent;
    }
}
