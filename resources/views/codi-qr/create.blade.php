@extends('layouts.app')
@section('title', 'Generar QR CoDi')

@section('content')
    <x-page-header title="Cobro rápido con QR CoDi" subtitle="POST /codi/qr">
        <a href="{{ route('codi-qr.index') }}" class="btn">Historial</a>
    </x-page-header>

    <form method="POST" action="{{ route('codi-qr.store') }}" data-once class="card space-y-5">
        @csrf

        <div>
            <label for="amount" class="label">Monto (MXN) *</label>
            <input id="amount" name="amount" type="number" step="0.01" min="0" inputmode="decimal" required autofocus
                   value="{{ old('amount') }}" class="input text-lg">
            <p class="hint">Usa <strong>0</strong> para que el pagador capture el monto al escanear.</p>
            <x-field-error name="amount" />
        </div>

        <div>
            <label for="concept" class="label">Concepto</label>
            <input id="concept" name="concept" type="text" maxlength="40" value="{{ old('concept') }}"
                   data-char-counter="#concept-count" class="input">
            <p class="hint"><span id="concept-count">0</span>/40</p>
            <x-field-error name="concept" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="expiration" class="label">Expiración</label>
                <select id="expiration" name="expiration" class="input">
                    @foreach ([0 => 'Sin expiración', 360 => '6 minutos', 600 => '10 minutos', 900 => '15 minutos',
                               1800 => '30 minutos', 3600 => '1 hora', 86400 => '24 horas'] as $seconds => $label)
                        <option value="{{ $seconds }}" @selected((int) old('expiration', 0) === $seconds)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="hint">El QR se puede pagar más de una vez hasta que expire.</p>
                <x-field-error name="expiration" />
            </div>

            <div>
                <label for="num_ref" class="label">Referencia numérica</label>
                <input id="num_ref" name="num_ref" type="text" inputmode="numeric" pattern="[0-9]{1,7}" maxlength="7"
                       placeholder="0" value="{{ old('num_ref') }}" class="input">
                <p class="hint">De 1 a 7 dígitos.</p>
                <x-field-error name="num_ref" />
            </div>
        </div>

        <details class="panel" @if ($errors->hasAny(['bank_account_id', 'metadata', 'metadata.*'])) open @endif>
            <summary class="-my-1 cursor-pointer py-1 text-sm font-medium">Opciones avanzadas</summary>

            <div class="mt-4 space-y-4">
                <x-bank-account-input :accounts="$bankAccounts" />

                <label class="check">
                    <input type="hidden" name="generate_image" value="0">
                    <input type="checkbox" name="generate_image" value="1" @checked(old('generate_image')) class="rounded border-gray-300">
                    Generar imagen en Pey (<code>qrImage</code>; la respuesta es más lenta)
                </label>

                <x-metadata-fields />
            </div>
        </details>

        <button type="submit" class="btn btn-primary btn-mobile-block" data-loading="Generando…">Generar QR</button>
    </form>
@endsection
