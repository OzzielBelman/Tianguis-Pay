<?php

namespace App\Models\Concerns;

/**
 * Ventana de pago de un cobro con `expires_at`.
 *
 * Un pago hecho en los últimos segundos puede tardar en aparecer en Pey. Si el
 * cobro se marcara EXPIRED en cuanto vence, `pey:sync` y la verificación
 * automática dejarían de consultarlo y ese pago nunca se reflejaría. Por eso
 * solo se cierra pasado un margen de gracia.
 */
trait HasPaymentWindow
{
    public const PAYMENT_GRACE_SECONDS = 30;

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Vencido y además pasado el margen de gracia: ya se puede cerrar como EXPIRED. */
    public function isPastPaymentWindow(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->copy()->addSeconds(self::PAYMENT_GRACE_SECONDS)->isPast();
    }
}
