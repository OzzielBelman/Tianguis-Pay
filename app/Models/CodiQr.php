<?php

namespace App\Models;

use App\Enums\CodiQrStatus;
use App\Models\Concerns\TracksPeyErrors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CodiQr extends Model
{
    use HasUlids, TracksPeyErrors;

    protected $fillable = [
        'codi_qr_id', 'amount', 'concept', 'expiration', 'num_ref', 'bank_account_id',
        'generate_image', 'metadata', 'qr_string', 'qr_image', 'status', 'expires_at',
        'paid_at', 'synced_at', 'last_http_status', 'last_error_type', 'last_error_message',
        'last_request_id', 'user_id',
    ];

    /** El PNG en base64 es pesado: fuera de serializaciones por defecto. */
    protected $hidden = ['qr_image'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expiration' => 'integer',
            'generate_image' => 'boolean',
            'metadata' => 'array',
            'status' => CodiQrStatus::class,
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

    /** QR emitidos que todavía pueden recibir pagos (o cuyo estatus hay que cerrar). */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', CodiQrStatus::Created);
    }

    public function isOpenAmount(): bool
    {
        return (float) $this->amount === 0.0;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
