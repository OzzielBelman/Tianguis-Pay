<?php

namespace App\Enums;

/**
 * `payableType` de una transacción de Pey. La columna se guarda como string
 * (no con cast) para tolerar valores nuevos que Pey agregue en el futuro.
 */
enum PayableType: string
{
    case PaymentLink = 'PAYMENT_LINK';
    case CodiQr = 'API_CODI_QR';
    case CodiPush = 'API_CODI_PN';

    public function label(): string
    {
        return match ($this) {
            self::PaymentLink => 'Liga de pago',
            self::CodiQr => 'QR CoDi',
            self::CodiPush => 'Push CoDi',
        };
    }
}
