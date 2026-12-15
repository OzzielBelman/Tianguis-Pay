<?php

namespace App\Enums;

use App\Enums\Contracts\HasBadge;

/**
 * Estatus CoDi de una cuenta bancaria. PENDING/PROCESSING/ACTIVE/ERROR son el
 * `codiStatus` de Pey; REGISTERING y FAILED son solo locales (llamada en curso / rechazada).
 */
enum BankAccountStatus: string implements HasBadge
{
    case Registering = 'REGISTERING';
    case Pending = 'PENDING';
    case Processing = 'PROCESSING';
    case Active = 'ACTIVE';
    case Error = 'ERROR';       // Banxico rechazó el registro (ver codi_error_message)
    case Failed = 'FAILED';     // Pey rechazó la solicitud de registro

    public function label(): string
    {
        return match ($this) {
            self::Registering => 'Registrando',
            self::Pending => 'Pendiente (hasta 5 días hábiles)',
            self::Processing => 'En proceso con Banxico',
            self::Active => 'Activa',
            self::Error => 'Rechazada por Banxico',
            self::Failed => 'Error de registro',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-green-100 text-green-800',
            self::Pending, self::Processing, self::Registering => 'bg-yellow-100 text-yellow-800',
            self::Error, self::Failed => 'bg-red-100 text-red-800',
        };
    }

    public function isAwaitingActivation(): bool
    {
        return in_array($this, [self::Pending, self::Processing], true);
    }
}
