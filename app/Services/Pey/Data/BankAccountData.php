<?php

namespace App\Services\Pey\Data;

/**
 * POST /bank-account (solo id + codiStatus) o GET /bank-account/{id} (todos los campos).
 */
final readonly class BankAccountData
{
    public function __construct(
        public string $id,
        public string $codiStatus,
        public ?string $alias = null,
        public ?string $name = null,
        public ?string $clabe = null,
        public ?string $entity = null,
        public ?string $taxId = null,
        public ?string $errorMessage = null,
        public ?int $dateCreated = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            codiStatus: (string) ($data['codiStatus'] ?? 'PENDING'),
            alias: $data['alias'] ?? null,
            name: $data['name'] ?? null,
            clabe: $data['clabe'] ?? null,
            entity: $data['entity'] ?? null,
            taxId: $data['taxId'] ?? null,
            errorMessage: $data['errorMessage'] ?? null,
            dateCreated: isset($data['dateCreated']) ? (int) $data['dateCreated'] : null,
        );
    }
}
