<?php

namespace App\Enums;

use App\Enums\Contracts\HasBadge;

enum TransactionStatus: string implements HasBadge
{
    case Pending = 'PENDING';
    case Paid = 'PAID';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Paid => 'Pagada',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-yellow-100 text-yellow-800',
            self::Paid => 'bg-green-100 text-green-800',
        };
    }
}
