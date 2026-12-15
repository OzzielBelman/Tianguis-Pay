<?php

namespace App\Services\Pey\Data;

/** 201 de POST /codi/qr */
final readonly class CodiQrResult
{
    public function __construct(
        public string $id,
        public string $qrString,
        public ?string $qrImage = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            qrString: (string) $data['qrString'],
            qrImage: $data['qrImage'] ?? null, // puede ser null aunque generateImage=true
        );
    }
}
