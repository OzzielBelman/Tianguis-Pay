<?php

namespace App\Models;

use App\Enums\CodiPushStatus;
use App\Models\Concerns\TracksPeyErrors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CodiPushNotification extends Model
{
    use HasUlids, TracksPeyErrors;

    protected $fillable = [
        'transaction_id', 'codi_id', 'amount', 'phone_number', 'concept', 'expiration', 'num_ref',
        'bank_account_id', 'metadata', 'status', 'expires_at', 'paid_at', 'synced_at',
        'last_http_status', 'last_error_type', 'last_error_message', 'last_request_id', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expiration' => 'integer',
            'metadata' => 'array',
            'status' => CodiPushStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id', 'pey_id');
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(PeyTransaction::class, 'transactionable')->latest('date_created');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', CodiPushStatus::Sent);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** 55 1234 5678 → para mostrar sin exponer el número completo. */
    public function getMaskedPhoneAttribute(): string
    {
        return str_repeat('•', 6).substr((string) $this->phone_number, -4);
    }
}
