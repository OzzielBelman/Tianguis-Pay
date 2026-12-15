<?php

namespace App\Models;

use App\Enums\BankAccountEntity;
use App\Enums\BankAccountStatus;
use App\Models\Concerns\TracksPeyErrors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    use HasUlids, TracksPeyErrors;

    protected $fillable = [
        'pey_id', 'alias', 'name', 'clabe', 'entity', 'tax_id', 'status', 'codi_error_message',
        'pey_created_at', 'synced_at', 'last_http_status', 'last_error_type', 'last_error_message',
        'last_request_id', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'entity' => BankAccountEntity::class,
            'status' => BankAccountStatus::class,
            'pey_created_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function codiQrs(): HasMany
    {
        return $this->hasMany(CodiQr::class, 'bank_account_id', 'pey_id');
    }

    public function codiPushNotifications(): HasMany
    {
        return $this->hasMany(CodiPushNotification::class, 'bank_account_id', 'pey_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PeyTransaction::class, 'bank_account_id', 'pey_id')->latest('date_paid');
    }

    /** Solo las cuentas ACTIVE pueden usarse como bankAccountId. */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', BankAccountStatus::Active)->whereNotNull('pey_id');
    }

    public function scopeAwaitingActivation(Builder $query): void
    {
        $query->whereIn('status', [BankAccountStatus::Pending, BankAccountStatus::Processing])
            ->whereNotNull('pey_id');
    }

    /** 032180000118359719 → ••••••••••••••9719 */
    public function getMaskedClabeAttribute(): string
    {
        return str_repeat('•', 14).substr((string) $this->clabe, -4);
    }
}
