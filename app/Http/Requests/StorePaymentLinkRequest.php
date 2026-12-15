<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasPeyMetadata;
use Illuminate\Foundation\Http\FormRequest;

/** Reglas de POST /payment-link/create según pey-openapi.json. */
class StorePaymentLinkRequest extends FormRequest
{
    use HasPeyMetadata;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'success_url' => trim((string) $this->input('success_url')),
            'back_url' => trim((string) $this->input('back_url')),
            'has_tip' => $this->boolean('has_tip'),
            'is_multiple_payments' => $this->boolean('is_multiple_payments'),
            'client_reference_id' => filled($this->input('client_reference_id')) ? trim((string) $this->input('client_reference_id')) : null,
            'metadata' => $this->normalizedMetadataRows(),
        ]);
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'success_url' => ['required', 'url:https', 'max:2048'],
            'back_url' => ['required', 'url:https', 'max:2048'],
            'has_tip' => ['boolean'],
            'is_multiple_payments' => ['boolean'],
            'client_reference_id' => ['nullable', 'string', 'max:255'],
            ...$this->metadataRules(),
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'monto',
            'success_url' => 'URL de éxito',
            'back_url' => 'URL de regreso',
            'client_reference_id' => 'referencia del cliente',
            ...$this->metadataAttributes(),
        ];
    }

    public function messages(): array
    {
        return [
            'amount.gt' => 'El monto debe ser mayor a 0.',
            'amount.decimal' => 'El monto admite máximo 2 decimales.',
            'success_url.url' => 'La URL de éxito debe ser válida y usar HTTPS.',
            'back_url.url' => 'La URL de regreso debe ser válida y usar HTTPS.',
            ...$this->metadataMessages(),
        ];
    }

    public function toServiceData(): array
    {
        $v = $this->validated();

        return [
            'amount' => $v['amount'],
            'success_url' => $v['success_url'],
            'back_url' => $v['back_url'],
            'has_tip' => (bool) $v['has_tip'],
            'is_multiple_payments' => (bool) $v['is_multiple_payments'],
            'client_reference_id' => $v['client_reference_id'],
            'metadata' => $this->metadataPayload(),
        ];
    }
}
