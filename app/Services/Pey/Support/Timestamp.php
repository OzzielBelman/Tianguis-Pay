<?php

namespace App\Services\Pey\Support;

use Illuminate\Support\Carbon;

final class Timestamp
{
    /** Pey devuelve fechas como Unix timestamp en segundos. */
    public static function toCarbon(?int $timestamp): ?Carbon
    {
        return $timestamp === null
            ? null
            : Carbon::createFromTimestamp($timestamp, config('app.timezone'));
    }
}
