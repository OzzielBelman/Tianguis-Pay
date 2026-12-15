<?php

namespace App\Services\Pey\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

/**
 * Error tipado de Pey. Toda respuesta 4xx/5xx o falla de red del PeyClient termina aquí,
 * con el envelope del spec: { "error": { "message", "type", "requestId" } }.
 */
final class PeyApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly string $errorType = 'UNKNOWN',
        public readonly ?string $requestId = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus ?? 0, $previous);
    }

    public static function fromResponse(Response $response): self
    {
        // null si el body no es JSON (p. ej. un 502 HTML de un gateway)
        $error = $response->json('error');
        $error = is_array($error) ? $error : [];

        return new self(
            message: (string) ($error['message'] ?? "HTTP {$response->status()} de Pey"),
            httpStatus: $response->status(),
            errorType: (string) ($error['type'] ?? 'HTTP_'.$response->status()),
            requestId: isset($error['requestId']) ? (string) $error['requestId'] : null,
        );
    }

    public static function connection(Throwable $e): self
    {
        return new self('No se pudo conectar con Pey: '.$e->getMessage(), null, 'CONNECTION_ERROR', null, $e);
    }

    public static function unexpected(Response $response, string $reason = 'Respuesta 2xx sin los campos esperados'): self
    {
        return new self($reason, $response->status(), 'UNEXPECTED_RESPONSE');
    }

    public static function misconfigured(): self
    {
        return new self('PEY_API_KEY no está configurada', null, 'MISCONFIGURED');
    }

    public function isRateLimited(): bool
    {
        return $this->httpStatus === 429 || $this->errorType === 'CALL_LIMIT_REACHED';
    }

    public function isNotFound(): bool
    {
        return $this->httpStatus === 404;
    }

    /** Timeout/red: la operación pudo haberse ejecutado en Pey aunque no tengamos respuesta. */
    public function isOutcomeUnknown(): bool
    {
        return $this->errorType === 'CONNECTION_ERROR';
    }

    /** Mensaje seguro y entendible para la UI (todos los `type` documentados en el spec). */
    public function userMessage(): string
    {
        return match ($this->errorType) {
            'INVALID_AMOUNT' => 'El monto no es válido para Pey.',
            'INVALID_PARAMETER', 'INVALID_PARAMETERS' => 'Algún dato no es válido para Pey.',
            'INCOMPLETE_PARAMETERS' => 'Faltan datos obligatorios en la solicitud.',
            'INVALID_REQUEST', 'BAD_REQUEST', 'REQUEST_PARSING_ERROR' => 'Pey rechazó la solicitud por formato inválido.',
            'INVALID_STATE' => 'La API Key no tiene CoDi habilitado o la cuenta no está activa. Contacta al administrador.',
            'PEY_CONSISTENCY_ERROR' => 'La configuración de la API Key en Pey está incompleta (por ejemplo, sin cuenta CoDi vinculada). Indica una cuenta destino o revisa Pey.',
            'AUTH_ERROR', 'HTTP_401' => 'Pey rechazó la API Key. Revisa PEY_API_KEY.',
            'INVALID_CLABE' => 'La CLABE no es válida o su banco no tiene CoDi habilitado.',
            'INVALID_URL' => 'Las URLs no son válidas: deben ser absolutas y usar HTTPS.',
            'INVALID_HAS_TIP' => 'El valor de propina no es válido.',
            'INVALID_CLIENT_REFERENCE_ID' => 'La referencia del cliente no es válida (máximo 255 caracteres).',
            'BANK_ACCOUNT_NOT_FOUND' => 'La cuenta bancaria no existe en Pey o pertenece a otra API Key.',
            'NOT_FOUND', 'HTTP_404' => 'El recurso no existe en Pey o pertenece a otra API Key.',
            'FORBIDDEN', 'HTTP_403' => 'No tienes permiso sobre este recurso en Pey.',
            'PAYMENT_LINK_NOT_PENDING' => 'La liga de pago ya no está pendiente: su monto no se puede cambiar.',
            'CONCURRENT_UPDATE' => 'La liga cambió mientras se actualizaba. Consulta su estatus e intenta de nuevo.',
            'CALL_LIMIT_REACHED' => 'Se alcanzó el límite de llamadas a Pey en este periodo. Intenta más tarde.',
            'SERVICE_UNAVAILABLE', 'FLAGS_UNAVAILABLE' => 'Pey está en mantenimiento temporal. Intenta de nuevo en unos minutos.',
            'INTERNAL_SERVER_ERROR' => 'Pey tuvo un error interno. Intenta de nuevo.',
            'CONNECTION_ERROR' => 'No hubo respuesta de Pey a tiempo. Si estabas creando algo, revisa el historial antes de reintentar: pudo haberse creado.',
            'UNEXPECTED_RESPONSE' => 'Pey respondió con un formato inesperado.',
            'MISCONFIGURED' => 'La integración con Pey no está configurada (falta PEY_API_KEY).',
            default => 'Ocurrió un error inesperado al comunicarse con Pey.',
        };
    }

    /** Texto técnico de Pey, solo para errores de validación donde ayuda al operador. */
    public function detail(): ?string
    {
        $validation = [
            'INVALID_AMOUNT', 'INVALID_PARAMETER', 'INVALID_PARAMETERS', 'INCOMPLETE_PARAMETERS',
            'INVALID_REQUEST', 'BAD_REQUEST', 'REQUEST_PARSING_ERROR', 'INVALID_URL', 'INVALID_CLABE',
            'INVALID_CLIENT_REFERENCE_ID', 'INVALID_HAS_TIP',
        ];

        return in_array($this->errorType, $validation, true) ? $this->getMessage() : null;
    }

    /** Estructura para session()->flash('pey_error', ...). */
    public function toFlash(): array
    {
        return [
            'message' => $this->userMessage(),
            'detail' => $this->detail(),
            'type' => $this->errorType,
            'request_id' => $this->requestId,
        ];
    }
}
