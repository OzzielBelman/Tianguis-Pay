@props(['accounts'])

<div>
    <label for="bank_account_id" class="label">Cuenta destino (ULID de Pey)</label>
    <input id="bank_account_id" name="bank_account_id" type="text" maxlength="26" list="bank-account-options"
           value="{{ old('bank_account_id') }}" class="input font-mono" autocomplete="off"
           placeholder="Vacío = cuenta CoDi vinculada a la API Key">
    <datalist id="bank-account-options">
        @foreach ($accounts as $account)
            <option value="{{ $account->pey_id }}">{{ $account->alias }} · {{ $account->masked_clabe }}</option>
        @endforeach
    </datalist>
    <p class="hint">
        Solo cuentas con estatus <strong>ACTIVE</strong>.
        @if ($accounts->isEmpty())
            <a href="{{ route('bank-accounts.index') }}" class="link">Registrar o importar una cuenta</a>.
        @endif
    </p>
    <x-field-error name="bank_account_id" />
</div>
