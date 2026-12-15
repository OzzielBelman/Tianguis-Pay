<?php

namespace App\Http\Requests\Concerns;

/**
 * Metadata de Pey capturada como filas clave/valor en el formulario:
 * máx. 50 pares, claves hasta 40 caracteres, valores escalares hasta 500.
 */
trait HasPeyMetadata
{
    /** Quita filas vacías y normaliza (llamar desde prepareForValidation). */
    protected function normalizedMetadataRows(): array
    {
        return collect($this->input('metadata', []))
            ->filter(fn ($row) => is_array($row) && (filled($row['key'] ?? null) || filled($row['value'] ?? null)))
            ->map(fn (array $row) => [
                'key' => trim((string) ($row['key'] ?? '')),
                'value' => isset($row['value']) ? (string) $row['value'] : null,
            ])
            ->values()
            ->all();
    }

    protected function metadataRules(): array
    {
        return [
            'metadata' => ['array', 'max:50'],
            'metadata.*.key' => ['required', 'string', 'max:40', 'distinct'],
            'metadata.*.value' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function metadataAttributes(): array
    {
        return [
            'metadata' => 'metadata',
            'metadata.*.key' => 'clave de metadata',
            'metadata.*.value' => 'valor de metadata',
        ];
    }

    protected function metadataMessages(): array
    {
        return [
            'metadata.max' => 'Máximo 50 pares de metadata.',
            'metadata.*.key.distinct' => 'Las claves de metadata no pueden repetirse.',
        ];
    }

    /** Filas validadas → objeto clave => valor, como lo espera Pey. */
    protected function metadataPayload(): array
    {
        return collect($this->validated('metadata', []))->pluck('value', 'key')->all();
    }
}
