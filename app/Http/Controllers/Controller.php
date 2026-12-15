<?php

namespace App\Http\Controllers;

use App\Services\Pey\Exceptions\PeyApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /**
     * Intervalo mínimo entre consultas a Pey por un mismo cobro. Si varias pestañas
     * verifican a la vez, solo una llega a Pey; las demás reciben lo ya guardado.
     */
    protected const STATUS_MIN_SYNC_SECONDS = 4;

    /** Regresa a la pantalla anterior con el error de Pey listo para mostrarse. */
    protected function backWithPeyError(PeyApiException $e, bool $withInput = false): RedirectResponse
    {
        $response = back()->with('pey_error', $e->toFlash());

        return $withInput ? $response->withInput() : $response;
    }

    /**
     * Verificación automática del pago (la página la consulta mientras el cobro está abierto).
     * Pey no tiene webhooks, así que aquí se consulta su API y se responde el estatus local.
     *
     * El modelo debe tener `status` (enum HasBadge con isOpen()), `synced_at` y `paid_at`.
     *
     * @param  callable(Model): mixed  $sync
     */
    protected function paymentStatusResponse(Model $model, callable $sync): JsonResponse
    {
        $before = $model->status;
        $error = null;

        $due = $model->synced_at === null
            || $model->synced_at->lte(now()->subSeconds(self::STATUS_MIN_SYNC_SECONDS));

        if ($before->isOpen() && $due) {
            try {
                $sync($model);
            } catch (PeyApiException $e) {
                $error = ['message' => $e->userMessage(), 'rate_limited' => $e->isRateLimited()];
            }
        }

        $status = $model->status;

        // Si cambió en esta consulta, deja el aviso listo para cuando la página se recargue.
        if ($status !== $before) {
            session()->flash('status', $status->value === 'PAID'
                ? '¡Pago recibido! Pey confirmó el pago.'
                : 'Estatus actualizado: '.$status->label());
        }

        return response()->json([
            'status' => $status->value,
            'label' => $status->label(),
            'open' => $status->isOpen(),
            'paid' => $status->value === 'PAID',
            'paid_at' => $model->paid_at?->toIso8601String(),
            'synced_at' => $model->synced_at?->toIso8601String(),
            'error' => $error,
        ]);
    }
}
