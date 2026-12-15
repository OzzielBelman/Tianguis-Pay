<?php

namespace App\Enums;

enum BankAccountEntity: string
{
    case Business = 'BUSINESS';
    case Person = 'PERSON';

    public function label(): string
    {
        return match ($this) {
            self::Business => 'Persona moral',
            self::Person => 'Persona física',
        };
    }

    /** Longitud del RFC según el tipo de titular (12 moral, 13 física). */
    public function taxIdLength(): int
    {
        return $this === self::Business ? 12 : 13;
    }
}
