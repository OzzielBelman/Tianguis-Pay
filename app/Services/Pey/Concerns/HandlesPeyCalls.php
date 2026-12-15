<?php

namespace App\Services\Pey\Concerns;

use App\Models\Concerns\TracksPeyErrors;
use App\Services\Pey\Exceptions\PeyApiException;
use BackedEnum;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

trait HandlesPeyCalls
{
    /**
     * Ejecuta una llamada a Pey; si falla, deja rastro en el modelo (last_*),
     * opcionalmente cambia su estatus, escribe un log sin datos sensibles y relanza.
     *
     * @template T
     *
     * @param  Model&TracksPeyErrors  $model
     * @param  Closure(): T  $call
     * @return T
     *
     * @throws PeyApiException
     */
    protected function attempt(Model $model, string $operation, Closure $call, ?BackedEnum $failedStatus = null): mixed
    {
        try {
            return $call();
        } catch (PeyApiException $e) {
            $model->recordPeyError($e, $failedStatus);

            // Nunca payloads ni metadata (pueden traer PII), ni la API Key.
            Log::warning("pey.{$operation}.failed", [
                'model' => $model::class,
                'id' => $model->getKey(),
                'http' => $e->httpStatus,
                'type' => $e->errorType,
                'request_id' => $e->requestId,
            ]);

            throw $e;
        }
    }
}
