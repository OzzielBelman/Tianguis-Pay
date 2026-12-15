<?php

namespace App\Enums;

use App\Enums\Contracts\HasBadge;

/**
 * Estatus de una liga de pago. PENDING/PROCESSING/PAID/PARTIAL vienen de Pey
 * (GET /payment-link/{id}); CREATING y FAILED son solo locales.
 */
enum PaymentLinkStatus: string implements HasBadge
{
    case Creating = 'CREATING';
    case Pending = 'PENDING';
    case Processing = 'PROCESSING';
    case Partial = 'PARTIAL';
    case Paid = 'PAID';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Creating => 'Creando',
            self::Pending => 'Pendiente de pago',
            self::Processing => 'Procesando pago',
            self::Partial => 'Pago parcial',
            self::Paid => 'Pagada',
            self::Failed => 'Error',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-green-100 text-green-800',
            self::Partial => 'bg-teal-100 text-teal-800',
            self::Pending => 'bg-blue-100 text-blue-800',
            self::Processing, self::Creating => 'bg-yellow-100 text-yellow-800',
            self::Failed => 'bg-red-100 text-red-800',
        };
    }

    /** Solo una liga PENDING admite cambio de monto (POST /payment-link/update). */
    public function canUpdateAmount(): bool
    {
        return $this === self::Pending;
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Processing, self::Partial], true);
    }
}
