<?php

namespace App\Models\Concerns;

use App\Services\Pey\Exceptions\PeyApiException;
use BackedEnum;
use Illuminate\Support\Str;

/**
 * Columnas last_http_status / last_error_type / last_error_message / last_request_id
 * para dejar rastro del último error devuelto por Pey en cada registro.
 */
trait TracksPeyErrors
{
    public function recordPeyError(PeyApiException $e, ?BackedEnum $status = null): void
    {
        $attributes = [
            'last_http_status' => $e->httpStatus,
            'last_error_type' => $e->errorType,
            'last_error_message' => Str::limit($e->getMessage(), 250, ''),
            'last_request_id' => $e->requestId,
        ];

        if ($status !== null) {
            $attributes['status'] = $status;
        }

        $this->forceFill($attributes)->save();
    }

    /** Atributos para limpiar el último error tras una llamada exitosa. */
    public static function clearedPeyError(): array
    {
        return [
            'last_http_status' => null,
            'last_error_type' => null,
            'last_error_message' => null,
            'last_request_id' => null,
        ];
    }

    public function hasPeyError(): bool
    {
        return $this->last_error_type !== null;
    }
}
