@extends('layouts.app')
@section('title', 'Liga de pago')

@section('content')
    <x-page-header title="Liga de pago" :subtitle="$link->client_reference_id">
        <x-status-badge :status="$link->status" class="self-center text-sm" />
        @if ($link->pey_id)
            <form method="POST" action="{{ route('payment-links.refresh', $link) }}" data-once>
                @csrf
                <button class="btn" data-loading="Consultando…">Consultar estatus</button>
            </form>
        @endif
    </x-page-header>

    <x-pey-error-info :model="$link" />

    @if ($link->url)
        <div class="grid gap-6 md:grid-cols-[auto_1fr]">
            <section class="print-area card text-center">
                <p class="text-2xl font-bold sm:text-3xl"><x-money :amount="$link->amount" /></p>
                <x-qr-code :value="$link->url" label="QR de la liga de pago" />
                <p class="text-sm text-gray-500">Escanea para abrir la página de pago</p>
            </section>

            <div class="no-print space-y-4">
                <div class="card space-y-3">
                    <h2 class="font-semibold">Compartir</h2>
                    <input readonly value="{{ $link->url }}" class="input font-mono text-xs" onclick="this.select()">
                    <div class="btn-group">
                        <button type="button" class="btn btn-primary" data-copy="{{ $link->url }}">Copiar liga</button>
                        <a href="{{ $link->url }}" target="_blank" rel="noopener" class="btn">Abrir</a>
                        <button type="button" class="btn" data-qr-download data-filename="liga-{{ $link->pey_id }}.png">Descargar QR</button>
                        <button type="button" class="btn" data-print>Imprimir</button>
                    </div>
                </div>

                @if ($link->status->canUpdateAmount())
                    <form method="POST" action="{{ route('payment-links.amount', $link) }}" data-once
                          data-confirm="¿Cambiar el monto de la liga? Quien ya la tenga abierta verá el nuevo monto."
                          class="card space-y-2">
                        @csrf
                        @method('PATCH')
                        <h2 class="font-semibold">Cambiar monto</h2>
                        <p class="text-xs text-gray-500">Solo es posible mientras la liga está pendiente.</p>
                        <div class="flex gap-2">
                            <input name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required value="{{ old('amount', $link->amount) }}"
                                   aria-label="Nuevo monto" class="input mt-0 min-w-0 flex-1 sm:max-w-[12rem]">
                            <button class="btn" data-loading="Guardando…">Actualizar</button>
                        </div>
                        <x-field-error name="amount" />
                    </form>
                @endif
            </div>
        </div>
    @endif

    <section class="no-print card">
        <dl class="dl">
            <dt>ID local</dt><dd class="font-mono">{{ $link->id }}</dd>
            <dt>ID en Pey</dt><dd class="font-mono">{{ $link->pey_id ?? '—' }}</dd>
            <dt>Monto restante</dt><dd>@if ($link->remaining_amount !== null)<x-money :amount="$link->remaining_amount" />@else — @endif</dd>
            <dt>Pagos</dt><dd>{{ $link->transaction_count }}</dd>
            <dt>Propina</dt><dd>{{ $link->has_tip ? 'Sí' : 'No' }}</dd>
            <dt>Pagos parciales</dt><dd>{{ $link->is_multiple_payments ? 'Sí' : 'No' }}</dd>
            <dt>Métodos</dt><dd>{{ $link->payment_methods ? implode(', ', $link->payment_methods) : '—' }}</dd>
            <dt>URL de éxito</dt><dd>{{ $link->success_url }}</dd>
            <dt>URL de regreso</dt><dd>{{ $link->back_url }}</dd>
            <dt>Última consulta</dt><dd>{{ $link->synced_at?->diffForHumans() ?? 'Nunca' }}</dd>
        </dl>
    </section>

    <section class="no-print card">
        <h2 class="mb-3 font-semibold">Pagos recibidos</h2>
        <x-transactions-table :transactions="$link->transactions" :show-origin="false" />
    </section>

    <div class="no-print"><x-metadata-list :metadata="$link->metadata" /></div>
@endsection
