<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Ninguna prueba debe salir a la API real de Pey.
        Http::preventStrayRequests();
    }

    /** Envelope de error del spec de Pey. */
    protected function peyError(string $type, string $message = 'error', string $requestId = 'req-test'): array
    {
        return ['error' => ['message' => $message, 'type' => $type, 'requestId' => $requestId]];
    }
}
