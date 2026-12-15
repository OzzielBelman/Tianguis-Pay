<?php

namespace App\Services\Pey\Data;

/** 200 de POST /payment-link/create */
final readonly class PaymentLinkResult
{
    public function __construct(
        public string $id,
        public string $url,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(id: (string) $data['id'], url: (string) $data['url']);
    }
}
