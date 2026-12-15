<?php

namespace App\Services\Pey\Data;

/**
 * Transaction Object de Pey. Normaliza las variantes del spec:
 * `id` (endpoints /transaction/*) o `transactionId` (transacciones dentro de una liga de pago).
 */
final readonly class TransactionData
{
    public function __construct(
        public string $id,
        public string $status,
        public float $amount,
        public ?float $base,
        public ?float $tip,
        public ?float $fee,
        public ?float $applicationFee,
        public string $currency,
        public ?string $paymentMethod,
        public ?string $payableType,
        public ?string $payableId,
        public ?string $description,
        public ?int $dateCreated,
        public ?int $datePaid,
        public array $metadata,
    ) {}

    /**
     * @param  array  $defaults  valores para campos que el endpoint no incluye
     *                           (p. ej. payableType en /transaction/codi/qr/{id})
     */
    public static function fromArray(array $data, array $defaults = []): self
    {
        $data += $defaults;
        $breakdown = is_array($data['amountBreakdown'] ?? null) ? $data['amountBreakdown'] : [];
        $num = fn ($v) => $v === null ? null : (float) $v;

        return new self(
            id: (string) ($data['id'] ?? $data['transactionId']),
            status: (string) ($data['status'] ?? 'PENDING'),
            amount: (float) ($data['amount'] ?? 0),
            base: $num($breakdown['base'] ?? null),
            tip: $num($breakdown['tip'] ?? null),
            fee: $num($breakdown['fee'] ?? null),
            applicationFee: $num($data['applicationFee'] ?? null),
            currency: (string) ($data['currency'] ?? 'MXN'),
            paymentMethod: $data['paymentMethod'] ?? null,
            payableType: $data['payableType'] ?? null,
            payableId: isset($data['payableId']) ? (string) $data['payableId'] : null,
            description: $data['description'] ?? null,
            dateCreated: isset($data['dateCreated']) ? (int) $data['dateCreated'] : null,
            datePaid: isset($data['datePaid']) ? (int) $data['datePaid'] : null,
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
        );
    }
}
