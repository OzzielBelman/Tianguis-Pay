<?php

namespace App\Services\Pey;

use App\Enums\CodiPushStatus;
use App\Enums\TransactionStatus;
use App\Models\CodiPushNotification;
use App\Services\Pey\Concerns\HandlesPeyCalls;
use App\Services\Pey\Exceptions\PeyApiException;
use App\Services\Pey\Support\Payload;
use Illuminate\Support\Facades\Log;

final class CodiPushService
{
    use HandlesPeyCalls;

    public function __construct(
        private readonly PeyClient $client,
        private readonly TransactionSyncService $transactions,
    ) {}

    /**
     * @param  array{amount: float|string, phone_number: string, concept: ?string, expiration: int,
     *               num_ref: string, bank_account_id: ?string, metadata: array<string, ?string>}  $data
     *
     * @throws PeyApiException
     */
    public function create(array $data, ?int $userId = null): CodiPushNotification
    {
        $push = CodiPushNotification::create([
            ...$data,
            'metadata' => $data['metadata'] ?: null,
            'status' => CodiPushStatus::Sending,
            'user_id' => $userId,
        ]);

        $result = $this->attempt(
            $push,
            'codi_push.create',
            fn () => $this->client->createCodiPush($this->payload($push)),
            CodiPushStatus::Failed,
        );

        $push->update([
            'transaction_id' => $result->transactionId,
            'codi_id' => $result->codiId,
            'status' => CodiPushStatus::Sent,
            'expires_at' => now()->addSeconds($push->expiration),
            ...CodiPushNotification::clearedPeyError(),
        ]);

        Log::info('pey.codi_push.sent', ['id' => $push->id, 'transaction_id' => $result->transactionId]);

        return $push;
    }

    /** Body de POST /codi/pn. */
    public function payload(CodiPushNotification $push): array
    {
        return Payload::build(
            [
                'amount' => Payload::amount($push->amount),
                'phoneNumber' => $push->phone_number,
                'expiration' => $push->expiration,
                'numRef' => $push->num_ref,
            ],
            [
                'concept' => $push->concept,
                'bankAccountId' => $push->bank_account_id,
                'metadata' => $push->metadata,
            ],
        );
    }

    /**
     * GET /transaction/{transactionId}: PAID → PAID; si sigue pendiente y ya pasó la ventana
     * de pago (expiración + margen de gracia) → EXPIRED.
     *
     * @throws PeyApiException
     */
    public function syncStatus(CodiPushNotification $push): CodiPushNotification
    {
        if (blank($push->transaction_id)) {
            return $push;
        }

        try {
            $tx = $this->attempt(
                $push,
                'codi_push.sync',
                fn () => $this->transactions->fetch($push->transaction_id, $push),
            );
        } catch (PeyApiException $e) {
            // Si Pey ya no la encuentra y la solicitud expiró, la cerramos localmente.
            if ($e->isNotFound() && $push->status === CodiPushStatus::Sent && $push->isPastPaymentWindow()) {
                $push->update(['status' => CodiPushStatus::Expired, 'synced_at' => now()]);

                return $push;
            }

            throw $e;
        }

        $changes = ['synced_at' => now(), ...CodiPushNotification::clearedPeyError()];

        if ($tx->status === TransactionStatus::Paid) {
            $changes['status'] = CodiPushStatus::Paid;
            $changes['paid_at'] = $tx->date_paid ?? $tx->date_created;
        } elseif ($push->status === CodiPushStatus::Sent && $push->isPastPaymentWindow()) {
            $changes['status'] = CodiPushStatus::Expired;
        }

        $push->update($changes);

        return $push;
    }
}
