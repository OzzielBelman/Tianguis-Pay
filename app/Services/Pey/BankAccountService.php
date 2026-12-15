<?php

namespace App\Services\Pey;

use App\Enums\BankAccountEntity;
use App\Enums\BankAccountStatus;
use App\Models\BankAccount;
use App\Services\Pey\Concerns\HandlesPeyCalls;
use App\Services\Pey\Data\BankAccountData;
use App\Services\Pey\Exceptions\PeyApiException;
use App\Services\Pey\Support\Payload;
use App\Services\Pey\Support\Timestamp;

final class BankAccountService
{
    use HandlesPeyCalls;

    public function __construct(
        private readonly PeyClient $client,
        private readonly TransactionSyncService $transactions,
    ) {}

    /**
     * POST /bank-account. La cuenta nace PENDING y Banxico la activa en hasta 5 días hábiles.
     *
     * @param  array{alias: string, name: string, clabe: string, entity: string, tax_id: ?string}  $data
     *
     * @throws PeyApiException
     */
    public function register(array $data, ?int $userId = null): BankAccount
    {
        $account = BankAccount::create([
            ...$data,
            'status' => BankAccountStatus::Registering,
            'user_id' => $userId,
        ]);

        $result = $this->attempt(
            $account,
            'bank_account.register',
            fn () => $this->client->registerBankAccount(Payload::build(
                [
                    'alias' => $account->alias,
                    'name' => $account->name,
                    'clabe' => $account->clabe,
                    'entity' => $account->entity->value,
                ],
                ['taxId' => $account->tax_id],
            )),
            BankAccountStatus::Failed,
        );

        $account->update([
            'pey_id' => $result->id,
            'status' => $this->mapStatus($result->codiStatus, BankAccountStatus::Pending),
            'synced_at' => now(),
            ...BankAccount::clearedPeyError(),
        ]);

        return $account;
    }

    /**
     * Da de alta localmente una cuenta que ya existe en Pey (registrada en otro sistema).
     *
     * @throws PeyApiException
     */
    public function import(string $peyId, ?int $userId = null): BankAccount
    {
        $existing = BankAccount::where('pey_id', $peyId)->first();
        if ($existing !== null) {
            return $this->refresh($existing);
        }

        $data = $this->client->getBankAccount($peyId);

        $account = new BankAccount(['user_id' => $userId, 'pey_id' => $data->id]);
        $this->apply($account, $data);

        return $account;
    }

    /**
     * GET /bank-account/{id}: actualiza codiStatus (y errorMessage si es ERROR).
     *
     * @throws PeyApiException
     */
    public function refresh(BankAccount $account): BankAccount
    {
        if (blank($account->pey_id)) {
            return $account;
        }

        $data = $this->attempt(
            $account,
            'bank_account.refresh',
            fn () => $this->client->getBankAccount($account->pey_id),
        );

        $this->apply($account, $data);

        return $account;
    }

    /**
     * GET /transaction/bank-account/{id}: guarda los pagos recibidos por la cuenta.
     *
     * @throws PeyApiException
     */
    public function syncTransactions(BankAccount $account, int $maxPages = 1): int
    {
        return $this->attempt(
            $account,
            'bank_account.transactions',
            fn () => $this->transactions->syncBankAccount($account, $maxPages),
        );
    }

    private function apply(BankAccount $account, BankAccountData $data): void
    {
        $account->fill(array_filter([
            'alias' => $data->alias,
            'name' => $data->name,
            'clabe' => $data->clabe,
            'entity' => $data->entity !== null ? BankAccountEntity::tryFrom($data->entity) : null,
            'tax_id' => $data->taxId,
        ], fn ($v) => $v !== null));

        $account->fill([
            'status' => $this->mapStatus($data->codiStatus, $account->status ?? BankAccountStatus::Pending),
            'codi_error_message' => $data->errorMessage,
            'pey_created_at' => Timestamp::toCarbon($data->dateCreated) ?? $account->pey_created_at,
            'synced_at' => now(),
            ...BankAccount::clearedPeyError(),
        ]);

        $account->save();
    }

    private function mapStatus(string $codiStatus, BankAccountStatus $fallback): BankAccountStatus
    {
        $status = BankAccountStatus::tryFrom($codiStatus);

        // Solo aceptamos los valores que vienen de Pey, no los locales.
        return in_array($status, [
            BankAccountStatus::Pending, BankAccountStatus::Processing,
            BankAccountStatus::Active, BankAccountStatus::Error,
        ], true) ? $status : $fallback;
    }
}
