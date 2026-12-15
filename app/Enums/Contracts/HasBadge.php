<?php

namespace App\Enums\Contracts;

/**
 * Enum que se puede pintar como "badge" en la UI (<x-status-badge>).
 */
interface HasBadge
{
    public function label(): string;

    public function badgeClasses(): string;
}
