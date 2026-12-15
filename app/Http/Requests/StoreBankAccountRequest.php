<?php

namespace App\Http\Requests;

use App\Enums\BankAccountEntity;
use App\Rules\Clabe;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Reglas de POST /bank-account según pey-openapi.json. */
class StoreBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'alias' => trim((string) $this->input('alias')),
            'name' => trim((string) $this->input('name')),
            'clabe' => preg_replace('/\D+/', '', (string) $this->input('clabe')),
            'tax_id' => filled($this->input('tax_id')) ? mb_strtoupper(trim((string) $this->input('tax_id'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'alias' => ['required', 'string', 'min:1', 'max:255'],
            'name' => ['required', 'string', 'min:1', 'max:255'],
            'clabe' => ['required', 'string', new Clabe],
            'entity' => ['required', Rule::enum(BankAccountEntity::class)],
            'tax_id' => ['nullable', 'string', 'min:12', 'max:13', function (string $attribute, mixed $value, Closure $fail) {
                $entity = BankAccountEntity::tryFrom((string) $this->input('entity'));
                if ($entity === null) {
                    return;
                }

                // RFC: 3 letras (moral) o 4 (física) + fecha AAMMDD + homoclave de 3.
                $letters = $entity === BankAccountEntity::Business ? 3 : 4;
                if (! preg_match('/^[A-ZÑ&]{'.$letters.'}[0-9]{6}[A-Z0-9]{3}$/u', (string) $value)) {
                    $fail("El RFC debe tener {$entity->taxIdLength()} caracteres para una {$entity->label()}.");
                }
            }],
        ];
    }

    public function attributes(): array
    {
        return [
            'alias' => 'alias',
            'name' => 'titular',
            'clabe' => 'CLABE',
            'entity' => 'tipo de titular',
            'tax_id' => 'RFC',
        ];
    }

    public function toServiceData(): array
    {
        $v = $this->validated();

        return [
            'alias' => $v['alias'],
            'name' => $v['name'],
            'clabe' => $v['clabe'],
            'entity' => $v['entity'],
            'tax_id' => $v['tax_id'],
        ];
    }
}
