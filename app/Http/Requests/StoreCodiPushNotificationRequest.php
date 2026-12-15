<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasPeyMetadata;
use Illuminate\Foundation\Http\FormRequest;

/** Reglas de POST /codi/pn según pey-openapi.json. */
class StoreCodiPushNotificationRequest extends FormRequest
{
    use HasPeyMetadata;

    public const MIN_EXPIRATION = 360;

    public const MAX_AMOUNT = 1_000_000;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // Acepta "55 1234-5678" y lo deja en 10 dígitos.
            'phone_number' => preg_replace('/\D+/', '', (string) $this->input('phone_number')),
            'concept' => filled($this->input('concept')) ? trim((string) $this->input('concept')) : null,
            'expiration' => $this->filled('expiration') ? $this->input('expiration') : self::MIN_EXPIRATION,
            'num_ref' => $this->filled('num_ref') ? trim((string) $this->input('num_ref')) : '0',
            'bank_account_id' => filled($this->input('bank_account_id')) ? strtoupper(trim((string) $this->input('bank_account_id'))) : null,
            'metadata' => $this->normalizedMetadataRows(),
        ]);
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:'.self::MAX_AMOUNT, 'decimal:0,2'],
            'phone_number' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
            // El spec no fija longitud para el concepto de push; 255 = tamaño de la columna.
            'concept' => ['nullable', 'string', 'max:255'],
            'expiration' => ['required', 'integer', 'min:'.self::MIN_EXPIRATION],
            'num_ref' => ['required', 'string', 'regex:/^[0-9]{1,7}$/'],
            'bank_account_id' => ['nullable', 'string', 'ulid'],
            ...$this->metadataRules(),
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'monto',
            'phone_number' => 'teléfono',
            'concept' => 'concepto',
            'expiration' => 'expiración',
            'num_ref' => 'referencia numérica',
            'bank_account_id' => 'cuenta destino',
            ...$this->metadataAttributes(),
        ];
    }

    public function messages(): array
    {
        return [
            'amount.gt' => 'El monto debe ser mayor a 0.',
            'amount.max' => 'El monto máximo para una notificación push es $1,000,000 MXN.',
            'amount.decimal' => 'El monto admite máximo 2 decimales.',
            'phone_number.regex' => 'El teléfono debe tener 10 dígitos.',
            'expiration.min' => 'La expiración mínima es de 360 segundos (6 minutos).',
            'num_ref.regex' => 'La referencia debe tener de 1 a 7 dígitos (solo números).',
            'bank_account_id.ulid' => 'La cuenta destino debe ser un identificador ULID de Pey (26 caracteres).',
            ...$this->metadataMessages(),
        ];
    }

    public function toServiceData(): array
    {
        $v = $this->validated();

        return [
            'amount' => $v['amount'],
            'phone_number' => $v['phone_number'],
            'concept' => $v['concept'],
            'expiration' => (int) $v['expiration'],
            'num_ref' => $v['num_ref'],
            'bank_account_id' => $v['bank_account_id'],
            'metadata' => $this->metadataPayload(),
        ];
    }
}
