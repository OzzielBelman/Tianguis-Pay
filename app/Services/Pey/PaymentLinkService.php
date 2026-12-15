<?php

namespace App\Services\Pey;

use App\Enums\PaymentLinkStatus;
use App\Models\PaymentLink;
use App\Services\Pey\Concerns\HandlesPeyCalls;
use App\Services\Pey\Exceptions\PeyApiException;
use App\Services\Pey\Support\Payload;
use App\Services\Pey\Support\Timestamp;

final class PaymentLinkService
{
    use HandlesPeyCalls;

    public function __construct(
        private readonly PeyClient $client,
        private readonly TransactionSyncService $transactions,
    ) {}

    /**
     * POST /payment-link/create
     *
     * @param  array{amount: float|string, success_url: string, back_url: string, has_tip: bool,
     *               client_reference_id: ?string, is_multiple_payments: bool, metadata: array<string, ?string>}  $data
     *
     * @throws PeyApiException
     */
    public function create(array $data, ?int $userId = null): PaymentLink
    {
        $link = PaymentLink::create([
            ...$data,
            'metadata' => $data['metadata'] ?: null,
            'status' => PaymentLinkStatus::Creating,
            'user_id' => $userId,
        ]);

        $result = $this->attempt(
            $link,
            'payment_link.create',
            fn () => $this->client->createPaymentLink($this->payload($link)),
            PaymentLinkStatus::Failed,
        );

        $link->update([
            'pey_id' => $result->id,
            'url' => $result->url,
            'status' => PaymentLinkStatus::Pending,
            'remaining_amount' => $link->amount,
            ...PaymentLink::clearedPeyError(),
        ]);

        return $link;
    }

    /** Body de POST /payment-link/create. */
    public function payload(PaymentLink $link): array
    {
        return Payload::build(
            [
                'amount' => Payload::amount($link->amount),
                'successUrl' => $link->success_url,
                'backUrl' => $link->back_url,
                'hasTip' => $link->has_tip,
                'isMultiplePayments' => $link->is_multiple_payments,
            ],
            [
                'clientReferenceId' => $link->client_reference_id,
                'metadata' => $link->metadata,
            ],
        );
    }

    /**
     * POST /payment-link/update — solo el monto y solo mientras esté PENDING.
     * Ante 409 (ya no está pendiente) se refresca el estatus para que la UI quede al día.
     *
     * @throws PeyApiException
     */
    public function updateAmount(PaymentLink $link, float|string $amount): PaymentLink
    {
        try {
            $result = $this->attempt(
                $link,
                'payment_link.update',
                fn () => $this->client->updatePaymentLinkAmount($link->pey_id, Payload::amount($amount)),
            );
        } catch (PeyApiException $e) {
            if ($e->httpStatus === 409) {
                rescue(fn () => $this->refresh($link), report: false);
            }

            throw $e;
        }

        $link->update([
            'amount' => $result['amount'],
            'remaining_amount' => $result['amount'],
            ...PaymentLink::clearedPeyError(),
        ]);

        return $link;
    }

    /**
     * GET /payment-link/{id}: estatus, monto restante y transacciones pagadas.
     *
     * @throws PeyApiException
     */
    public function refresh(PaymentLink $link): PaymentLink
    {
        if (blank($link->pey_id)) {
            return $link;
        }

        $data = $this->attempt($link, 'payment_link.refresh', fn () => $this->client->getPaymentLink($link->pey_id));

        foreach ($data->transactions as $tx) {
            $this->transactions->upsert($tx, $link);
        }

        $link->update([
            'status' => PaymentLinkStatus::tryFrom($data->status) ?? $link->status,
            'amount' => $data->amount ?: $link->amount,
            'remaining_amount' => $data->remainingAmount,
            'transaction_count' => $data->transactionCount,
            'has_tip' => $data->hasTip,
            'is_multiple_payments' => $data->isMultiplePayments,
            'payment_methods' => $data->paymentMethods ?: null,
            'pey_created_at' => Timestamp::toCarbon($data->dateCreated) ?? $link->pey_created_at,
            'synced_at' => now(),
            ...PaymentLink::clearedPeyError(),
        ]);

        return $link;
    }
}
