<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Importar una cuenta que ya existe en Pey por su ULID (GET /bank-account/{id}). */
class ImportBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['pey_id' => strtoupper(trim((string) $this->input('pey_id')))]);
    }

    public function rules(): array
    {
        return ['pey_id' => ['required', 'string', 'ulid']];
    }

    public function attributes(): array
    {
        return ['pey_id' => 'ID de la cuenta en Pey'];
    }

    public function messages(): array
    {
        return ['pey_id.ulid' => 'El ID debe ser un ULID de Pey (26 caracteres).'];
    }
}
