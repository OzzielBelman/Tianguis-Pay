<?php

namespace App\Http\Controllers;

use App\Services\Pey\Exceptions\PeyApiException;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /** Regresa a la pantalla anterior con el error de Pey listo para mostrarse. */
    protected function backWithPeyError(PeyApiException $e, bool $withInput = false): RedirectResponse
    {
        $response = back()->with('pey_error', $e->toFlash());

        return $withInput ? $response->withInput() : $response;
    }
}
