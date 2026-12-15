<?php

namespace App\Models;

use App\Enums\PaymentLinkStatus;
use App\Models\Concerns\TracksPeyErrors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PaymentLink extends Model
{
    use HasUlids, TracksPeyErrors;

    protected $fillable = [
        'pey_id', 'url', 'amount', 'success_url', 'back_url', 'has_tip', 'client_reference_id',
        'metadata', 'is_multiple_payments', 'remaining_amount', 'transaction_count',
        'payment_methods', 'pey_created_at', 'status', 'synced_at', 'last_http_status',
        'last_error_type', 'last_error_message', 'last_request_id', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'has_tip' => 'boolean',
            'is_multiple_payments' => 'boolean',
            'transaction_count' => 'integer',
            'metadata' => 'array',
            'payment_methods' => 'array',
            'status' => PaymentLinkStatus::class,
            'pey_created_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(PeyTransaction::class, 'transactionable')->latest('date_paid');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [
            PaymentLinkStatus::Pending,
            PaymentLinkStatus::Processing,
            PaymentLinkStatus::Partial,
        ]);
    }
}
