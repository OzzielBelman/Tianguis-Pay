<?php

namespace App\Services\Pey;

use App\Enums\TransactionStatus;
use App\Models\BankAccount;
use App\Models\CodiPushNotification;
use App\Models\CodiQr;
use App\Models\PaymentLink;
use App\Models\PeyTransaction;
use App\Services\Pey\Data\TransactionData;
use App\Services\Pey\Data\TransactionPage;
use App\Services\Pey\Exceptions\PeyApiException;
use App\Services\Pey\Support\Timestamp;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Guarda (upsert por pey_id) las transacciones de Pey y las enlaza con el
 * QR / push / liga local que las originó.
 */
final class TransactionSyncService
{
    public function __construct(private readonly PeyClient $client) {}

    public function upsert(TransactionData $tx, ?Model $owner = null, ?string $bankAccountId = null): PeyTransaction
    {
        $transaction = PeyTransaction::firstOrNew(['pey_id' => $tx->id]);

        $transaction->fill([
            'status' => TransactionStatus::tryFrom($tx->status) ?? TransactionStatus::Pending,
            'amount' => $tx->amount,
            'amount_base' => $tx->base,
            'amount_tip' => $tx->tip,
            'amount_fee' => $tx->fee,
            'application_fee' => $tx->applicationFee,
            'currency' => $tx->currency,
            'payment_method' => $tx->paymentMethod,
            'payable_type' => $tx->payableType ?? $transaction->payable_type,
            'payable_id' => $tx->payableId ?? $transaction->payable_id,
            'description' => $tx->description !== null ? mb_substr($tx->description, 0, 255) : null,
            'metadata' => $tx->metadata ?: null,
            'date_created' => Timestamp::toCarbon($tx->dateCreated),
            'date_paid' => Timestamp::toCarbon($tx->datePaid),
            'synced_at' => now(),
        ]);

        if ($bankAccountId !== null) {
            $transaction->bank_account_id = $bankAccountId;
        }

        $owner ??= $this->resolveOwner($tx);
        if ($owner !== null) {
            $transaction->transactionable()->associate($owner);
        }

        $transaction->save();

        return $transaction;
    }

    /** GET /transaction/{id} y guarda el resultado. */
    public function fetch(string $peyId, ?Model $owner = null): PeyTransaction
    {
        return $this->upsert($this->client->getTransaction($peyId), $owner);
    }

    /** GET /transaction/api-key (80 por página). Devuelve cuántas se guardaron. */
    public function syncApiKey(int $maxPages = 1): int
    {
        return $this->paginate(fn (?string $token) => $this->client->apiKeyTransactions($token), $maxPages);
    }

    /** GET /transaction/bank-account/{id} (solo pagadas, 80 por página). */
    public function syncBankAccount(BankAccount $account, int $maxPages = 1): int
    {
        if (blank($account->pey_id)) {
            return 0;
        }

        return $this->paginate(
            fn (?string $token) => $this->client->bankAccountTransactions($account->pey_id, $token),
            $maxPages,
            bankAccountId: $account->pey_id,
        );
    }

    /**
     * @param  Closure(?string): TransactionPage  $fetchPage
     *
     * @throws PeyApiException
     */
    public function paginate(Closure $fetchPage, int $maxPages, ?Model $owner = null, ?string $bankAccountId = null): int
    {
        $count = 0;
        $token = null;
        $pages = 0;

        do {
            $page = $fetchPage($token);

            foreach ($page->items as $tx) {
                $this->upsert($tx, $owner, $bankAccountId);
                $count++;
            }

            $token = $page->nextToken;
        } while ($token !== null && ++$pages < $maxPages);

        return $count;
    }

    /** Enlaza la transacción con su origen local usando payableType/payableId. */
    private function resolveOwner(TransactionData $tx): ?Model
    {
        return match ($tx->payableType) {
            'API_CODI_QR' => $tx->payableId
                ? CodiQr::where('codi_qr_id', $tx->payableId)->first()
                : null,
            // En push, el transactionId de POST /codi/pn ES el id de la transacción.
            'API_CODI_PN' => CodiPushNotification::where('transaction_id', $tx->id)
                ->when($tx->payableId, fn ($q) => $q->orWhere('codi_id', $tx->payableId))
                ->first(),
            'PAYMENT_LINK' => $tx->payableId
                ? PaymentLink::where('pey_id', $tx->payableId)->first()
                : null,
            default => null,
        };
    }
}
