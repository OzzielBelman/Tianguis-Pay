<?php

namespace App\Services\Pey\Data;

/** 200 de POST /codi/pn */
final readonly class CodiPushResult
{
    public function __construct(
        public string $transactionId,
        public ?string $codiId,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            transactionId: (string) $data['transactionId'],
            codiId: isset($data['codiId']) ? (string) $data['codiId'] : null,
        );
    }
}
