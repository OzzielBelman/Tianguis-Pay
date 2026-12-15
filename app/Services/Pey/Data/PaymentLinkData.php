<?php

namespace App\Services\Pey\Data;

/**
 * GET /payment-link/{id}. Las transacciones (solo pagadas) se convierten a TransactionData.
 */
final readonly class PaymentLinkData
{
    /** @param TransactionData[] $transactions */
    public function __construct(
        public string $id,
        public float $amount,
        public string $status,
        public ?float $remainingAmount,
        public int $transactionCount,
        public bool $hasTip,
        public bool $isMultiplePayments,
        public array $paymentMethods,
        public ?int $dateCreated,
        public array $transactions,
    ) {}

    public static function fromArray(array $data): self
    {
        $id = (string) $data['id'];

        return new self(
            id: $id,
            amount: (float) ($data['amount'] ?? 0),
            status: (string) ($data['status'] ?? 'PENDING'),
            remainingAmount: isset($data['remainingAmount']) ? (float) $data['remainingAmount'] : null,
            transactionCount: (int) ($data['transactionCount'] ?? 0),
            hasTip: (bool) ($data['hasTip'] ?? false),
            isMultiplePayments: (bool) ($data['isMultiplePayments'] ?? false),
            paymentMethods: (array) ($data['paymentMethods'] ?? []),
            dateCreated: isset($data['dateCreated']) ? (int) $data['dateCreated'] : null,
            transactions: array_map(
                fn (array $tx) => TransactionData::fromArray($tx, [
                    'status' => 'PAID',              // la liga solo lista transacciones pagadas
                    'payableType' => 'PAYMENT_LINK',
                    'payableId' => $id,
                ]),
                array_filter((array) ($data['transactions'] ?? []), 'is_array'),
            ),
        );
    }
}
