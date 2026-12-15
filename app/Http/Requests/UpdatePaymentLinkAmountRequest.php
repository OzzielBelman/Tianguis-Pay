<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Reglas de POST /payment-link/update (solo `amount`). */
class UpdatePaymentLinkAmountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
        ];
    }

    public function attributes(): array
    {
        return ['amount' => 'nuevo monto'];
    }

    public function messages(): array
    {
        return [
            'amount.gt' => 'El monto debe ser mayor a 0.',
            'amount.decimal' => 'El monto admite máximo 2 decimales.',
        ];
    }
}
