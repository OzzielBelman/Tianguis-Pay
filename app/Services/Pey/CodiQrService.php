<?php

namespace App\Services\Pey;

use App\Enums\CodiQrStatus;
use App\Enums\TransactionStatus;
use App\Models\CodiQr;
use App\Services\Pey\Concerns\HandlesPeyCalls;
use App\Services\Pey\Exceptions\PeyApiException;
use App\Services\Pey\Support\Payload;
use Illuminate\Support\Facades\Log;

final class CodiQrService
{
    use HandlesPeyCalls;

    /** /transaction/codi/qr/{id} trae 20 por página. */
    private const MAX_TX_PAGES = 5;

    public function __construct(
        private readonly PeyClient $client,
        private readonly TransactionSyncService $transactions,
    ) {}

    /**
     * @param  array{amount: float|string, concept: ?string, expiration: int, num_ref: string,
     *               bank_account_id: ?string, generate_image: bool, metadata: array<string, ?string>}  $data
     *
     * @throws PeyApiException
     */
    public function create(array $data, ?int $userId = null): CodiQr
    {
        // 1) Trazabilidad: el registro existe aunque la llamada falle o haga timeout.
        $qr = CodiQr::create([
            ...$data,
            'metadata' => $data['metadata'] ?: null,
            'status' => CodiQrStatus::Pending,
            'user_id' => $userId,
        ]);

        // 2) Llamada a Pey (sin reintentos). Si falla: FAILED + last_* + log, y relanza.
        $result = $this->attempt(
            $qr,
            'codi_qr.create',
            fn () => $this->client->createCodiQr($this->payload($qr)),
            CodiQrStatus::Failed,
        );

        // 3) Persistir respuesta. Pey no devuelve la fecha de expiración: se calcula aquí.
        $qr->update([
            'codi_qr_id' => $result->id,
            'qr_string' => $result->qrString,
            'qr_image' => $result->qrImage,
            'status' => CodiQrStatus::Created,
            'expires_at' => $qr->expiration > 0 ? now()->addSeconds($qr->expiration) : null,
            ...CodiQr::clearedPeyError(),
        ]);

        Log::info('pey.codi_qr.created', ['id' => $qr->id, 'idc' => $result->id]);

        return $qr;
    }

    /** Body de POST /codi/qr (camelCase; opcionales solo si tienen valor). */
    public function payload(CodiQr $qr): array
    {
        return Payload::build(
            [
                'amount' => Payload::amount($qr->amount),
                'expiration' => $qr->expiration,
                'numRef' => $qr->num_ref,
                'generateImage' => $qr->generate_image,
            ],
            [
                'concept' => $qr->concept,
                'bankAccountId' => $qr->bank_account_id,
                'metadata' => $qr->metadata,
            ],
        );
    }

    /**
     * Sincroniza GET /transaction/codi/qr/{IDC}:
     * con al menos un pago → PAID (paid_at = primer pago); si no y ya pasó la ventana
     * de pago (expiración + margen de gracia) → EXPIRED.
     *
     * @throws PeyApiException
     */
    public function syncStatus(CodiQr $qr): CodiQr
    {
        if (blank($qr->codi_qr_id)) {
            return $qr;
        }

        $this->attempt($qr, 'codi_qr.sync', fn () => $this->transactions->paginate(
            fn (?string $token) => $this->client->codiQrTransactions($qr->codi_qr_id, $token),
            self::MAX_TX_PAGES,
            owner: $qr,
            bankAccountId: $qr->bank_account_id,
        ));

        $firstPaid = $qr->transactions()
            ->reorder()
            ->where('status', TransactionStatus::Paid)
            ->orderByRaw('COALESCE(date_paid, date_created)')
            ->first();

        $changes = ['synced_at' => now(), ...CodiQr::clearedPeyError()];

        if ($firstPaid !== null) {
            $changes['status'] = CodiQrStatus::Paid;
            $changes['paid_at'] = $firstPaid->date_paid ?? $firstPaid->date_created;
        } elseif ($qr->status === CodiQrStatus::Created && $qr->isPastPaymentWindow()) {
            $changes['status'] = CodiQrStatus::Expired;
        }

        $qr->update($changes);

        return $qr;
    }
}
