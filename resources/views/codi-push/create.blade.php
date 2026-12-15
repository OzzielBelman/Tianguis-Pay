@extends('layouts.app')
@section('title', 'Cobro por push CoDi')

@section('content')
    <x-page-header title="Cobrar con notificación push CoDi" subtitle="POST /codi/pn — el pagador recibe la solicitud en la app de su banco">
        <a href="{{ route('codi-push.index') }}" class="btn">Historial</a>
    </x-page-header>

    <form method="POST" action="{{ route('codi-push.store') }}" data-once class="card space-y-5">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="amount" class="label">Monto (MXN) *</label>
                <input id="amount" name="amount" type="number" step="0.01" min="0.01" max="1000000" inputmode="decimal" required autofocus
                       value="{{ old('amount') }}" class="input text-lg">
                <p class="hint">Mayor a 0 y hasta $1,000,000.</p>
                <x-field-error name="amount" />
            </div>

            <div>
                <label for="phone_number" class="label">Teléfono del pagador *</label>
                <input id="phone_number" name="phone_number" type="tel" inputmode="numeric" required maxlength="14"
                       placeholder="5512345678" value="{{ old('phone_number') }}" class="input text-lg font-mono" autocomplete="off">
                <p class="hint">10 dígitos, registrado en CoDi.</p>
                <x-field-error name="phone_number" />
            </div>
        </div>

        <div>
            <label for="concept" class="label">Concepto</label>
            <input id="concept" name="concept" type="text" maxlength="255" value="{{ old('concept') }}" class="input">
            <x-field-error name="concept" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="expiration" class="label">Expiración</label>
                <select id="expiration" name="expiration" class="input">
                    @foreach ([360 => '6 minutos', 600 => '10 minutos', 900 => '15 minutos', 1800 => '30 minutos',
                               3600 => '1 hora', 86400 => '24 horas'] as $seconds => $label)
                        <option value="{{ $seconds }}" @selected((int) old('expiration', 360) === $seconds)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-field-error name="expiration" />
            </div>

            <div>
                <label for="num_ref" class="label">Referencia numérica</label>
                <input id="num_ref" name="num_ref" type="text" inputmode="numeric" pattern="[0-9]{1,7}" maxlength="7"
                       placeholder="0" value="{{ old('num_ref') }}" class="input">
                <x-field-error name="num_ref" />
            </div>
        </div>

        <details class="panel" @if ($errors->hasAny(['bank_account_id', 'metadata', 'metadata.*'])) open @endif>
            <summary class="-my-1 cursor-pointer py-1 text-sm font-medium">Opciones avanzadas</summary>
            <div class="mt-4 space-y-4">
                <x-bank-account-input :accounts="$bankAccounts" />
                <x-metadata-fields />
            </div>
        </details>

        <button type="submit" class="btn btn-primary btn-mobile-block" data-loading="Enviando…">Enviar solicitud de cobro</button>
    </form>
@endsection
