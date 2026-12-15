<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasPeyMetadata;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Reglas de POST /codi/qr según pey-openapi.json. */
class StoreCodiQrRequest extends FormRequest
{
    use HasPeyMetadata;

    public const MIN_EXPIRATION = 360;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'concept' => filled($this->input('concept')) ? trim((string) $this->input('concept')) : null,
            'expiration' => $this->filled('expiration') ? $this->input('expiration') : 0,
            'num_ref' => $this->filled('num_ref') ? trim((string) $this->input('num_ref')) : '0',
            'bank_account_id' => filled($this->input('bank_account_id')) ? strtoupper(trim((string) $this->input('bank_account_id'))) : null,
            'generate_image' => $this->boolean('generate_image'),
            'metadata' => $this->normalizedMetadataRows(),
        ]);
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'concept' => ['nullable', 'string', 'max:40'],
            'expiration' => ['required', 'integer', 'min:0', function (string $attribute, mixed $value, Closure $fail) {
                if ((int) $value > 0 && (int) $value < self::MIN_EXPIRATION) {
                    $fail('La expiración debe ser 0 (sin expiración) o al menos 360 segundos (6 minutos).');
                }
            }],
            'num_ref' => ['required', 'string', 'regex:/^[0-9]{1,7}$/'],
            'bank_account_id' => ['nullable', 'string', 'ulid'],
            'generate_image' => ['boolean'],
            ...$this->metadataRules(),
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'monto',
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
            'amount.decimal' => 'El monto admite máximo 2 decimales.',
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
            'concept' => $v['concept'],
            'expiration' => (int) $v['expiration'],
            'num_ref' => $v['num_ref'],
            'bank_account_id' => $v['bank_account_id'],
            'generate_image' => (bool) $v['generate_image'],
            'metadata' => $this->metadataPayload(),
        ];
    }
}
