<?php

namespace App\Enums;

use App\Enums\Contracts\HasBadge;

/**
 * Estatus local de un QR CoDi (POST /codi/qr).
 * El QR admite varios pagos mientras no expire: PAID = "al menos un pago".
 */
enum CodiQrStatus: string implements HasBadge
{
    case Pending = 'PENDING';   // insertado localmente, aún sin respuesta de Pey
    case Created = 'CREATED';   // QR emitido, sin pagos detectados
    case Paid = 'PAID';
    case Expired = 'EXPIRED';
    case Failed = 'FAILED';     // Pey rechazó la creación o no respondió

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Procesando',
            self::Created => 'Pendiente de pago',
            self::Paid => 'Pagado',
            self::Expired => 'Expirado',
            self::Failed => 'Error',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-green-100 text-green-800',
            self::Created => 'bg-blue-100 text-blue-800',
            self::Pending => 'bg-yellow-100 text-yellow-800',
            self::Expired => 'bg-gray-200 text-gray-700',
            self::Failed => 'bg-red-100 text-red-800',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Created;
    }
}
