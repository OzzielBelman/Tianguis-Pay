<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * CLABE de 18 dígitos con dígito verificador válido (ponderación 3-7-1, módulo 10).
 * Pey además valida que el banco tenga CoDi habilitado (error INVALID_CLABE).
 */
final class Clabe implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[0-9]{18}$/', $value)) {
            $fail('La :attribute debe tener exactamente 18 dígitos.');

            return;
        }

        if (! self::hasValidCheckDigit($value)) {
            $fail('El dígito verificador de la :attribute no es válido.');
        }
    }

    public static function hasValidCheckDigit(string $clabe): bool
    {
        $weights = [3, 7, 1];
        $sum = 0;

        for ($i = 0; $i < 17; $i++) {
            $sum += ((int) $clabe[$i] * $weights[$i % 3]) % 10;
        }

        return (10 - $sum % 10) % 10 === (int) $clabe[17];
    }
}
