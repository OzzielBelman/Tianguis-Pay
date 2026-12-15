<?php

namespace App\Services\Pey\Support;

final class Payload
{
    /**
     * Une los campos requeridos con los opcionales que tengan valor.
     * `filled()` conserva 0 y false, y descarta null, '' y arrays vacíos:
     * así `metadata: []` nunca se envía (se serializaría como array JSON, no como objeto).
     */
    public static function build(array $required, array $optional = []): array
    {
        return $required + array_filter($optional, fn ($value) => filled($value));
    }

    /** Monto en MXN con 2 decimales como número JSON. */
    public static function amount(mixed $amount): float
    {
        return round((float) $amount, 2);
    }
}
