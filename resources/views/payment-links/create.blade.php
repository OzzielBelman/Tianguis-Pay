@extends('layouts.app')
@section('title', 'Nueva liga de pago')

@section('content')
    <x-page-header title="Nueva liga de pago" subtitle="POST /payment-link/create">
        <a href="{{ route('payment-links.index') }}" class="btn">Ligas</a>
    </x-page-header>

    <form method="POST" action="{{ route('payment-links.store') }}" data-once class="card space-y-5">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="amount" class="label">Monto (MXN) *</label>
                <input id="amount" name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required autofocus
                       value="{{ old('amount') }}" class="input text-lg">
                <x-field-error name="amount" />
            </div>
            <div>
                <label for="client_reference_id" class="label">Referencia del cliente</label>
                <input id="client_reference_id" name="client_reference_id" maxlength="255" value="{{ old('client_reference_id') }}"
                       class="input" placeholder="Pedido #12345">
                <p class="hint">Tu identificador interno (máx. 255).</p>
                <x-field-error name="client_reference_id" />
            </div>
        </div>

        <div>
            <label for="success_url" class="label">URL de éxito *</label>
            <input id="success_url" name="success_url" type="url" required value="{{ old('success_url') }}" class="input"
                   placeholder="https://tu-sitio.mx/pago/exito">
            <x-field-error name="success_url" />
        </div>

        <div>
            <label for="back_url" class="label">URL de regreso / cancelación *</label>
            <input id="back_url" name="back_url" type="url" required value="{{ old('back_url') }}" class="input"
                   placeholder="https://tu-sitio.mx/carrito">
            <p class="hint">Ambas URLs deben usar HTTPS.</p>
            <x-field-error name="back_url" />
        </div>

        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:gap-6">
            <label class="check">
                <input type="hidden" name="has_tip" value="0">
                <input type="checkbox" name="has_tip" value="1" @checked(old('has_tip')) class="rounded border-gray-300">
                Permitir propina
            </label>
            <label class="check">
                <input type="hidden" name="is_multiple_payments" value="0">
                <input type="checkbox" name="is_multiple_payments" value="1" @checked(old('is_multiple_payments')) class="rounded border-gray-300">
                Aceptar pagos parciales
            </label>
        </div>

        <details class="panel" @if ($errors->hasAny(['metadata', 'metadata.*'])) open @endif>
            <summary class="-my-1 cursor-pointer py-1 text-sm font-medium">Metadata</summary>
            <div class="mt-4"><x-metadata-fields /></div>
        </details>

        <button type="submit" class="btn btn-primary btn-mobile-block" data-loading="Creando…">Crear liga</button>
    </form>
@endsection
