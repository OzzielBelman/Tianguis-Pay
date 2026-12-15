<?php

namespace App\Services\Pey\Data;

/** Página de transacciones con paginación por `nextToken`. */
final readonly class TransactionPage
{
    /** @param TransactionData[] $items */
    public function __construct(
        public array $items,
        public ?string $nextToken,
    ) {}

    public static function fromArray(array $data, array $defaults = []): self
    {
        return new self(
            items: array_map(
                fn (array $tx) => TransactionData::fromArray($tx, $defaults),
                array_values(array_filter((array) ($data['items'] ?? []), 'is_array')),
            ),
            nextToken: isset($data['nextToken']) && $data['nextToken'] !== '' ? (string) $data['nextToken'] : null,
        );
    }
}
