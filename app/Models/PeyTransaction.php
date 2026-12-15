<?php

namespace App\Models;

use App\Enums\PayableType;
use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PeyTransaction extends Model
{
    use HasUlids;

    protected $fillable = [
        'pey_id', 'status', 'amount', 'amount_base', 'amount_tip', 'amount_fee', 'application_fee',
        'currency', 'payment_method', 'payable_type', 'payable_id', 'description', 'metadata',
        'bank_account_id', 'date_created', 'date_paid', 'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'amount' => 'decimal:2',
            'amount_base' => 'decimal:2',
            'amount_tip' => 'decimal:2',
            'amount_fee' => 'decimal:2',
            'application_fee' => 'decimal:2',
            'metadata' => 'array',
            'date_created' => 'datetime',
            'date_paid' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    /** QR, push o liga de pago local que originó la transacción (si se pudo resolver). */
    public function transactionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id', 'pey_id');
    }

    /** URL del QR / push / liga local que originó la transacción, si se pudo enlazar. */
    public function ownerUrl(): ?string
    {
        $owner = $this->transactionable;

        return match (true) {
            $owner instanceof CodiQr => route('codi-qr.show', $owner),
            $owner instanceof CodiPushNotification => route('codi-push.show', $owner),
            $owner instanceof PaymentLink => route('payment-links.show', $owner),
            default => null,
        };
    }

    public function payableLabel(): string
    {
        return PayableType::tryFrom((string) $this->payable_type)?->label() ?? ($this->payable_type ?: '—');
    }
}
