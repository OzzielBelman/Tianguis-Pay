@extends('layouts.app')
@section('title', 'QR ' . ($qr->codi_qr_id ?? $qr->id))

@section('content')
    <x-page-header title="QR CoDi" :subtitle="$qr->codi_qr_id ? 'IDC ' . $qr->codi_qr_id : null">
        <x-status-badge :status="$qr->status" class="self-center text-sm" />
        <a href="{{ route('codi-qr.create') }}" class="btn">Nuevo cobro</a>
    </x-page-header>

    <x-pey-error-info :model="$qr" />

    @if ($qr->qr_string)
        <div class="grid gap-6 md:grid-cols-[auto_1fr]">
            <section class="print-area card text-center">
                <p class="text-2xl font-bold sm:text-3xl">
                    @if ($qr->isOpenAmount()) Monto libre @else <x-money :amount="$qr->amount" /> @endif
                </p>
                @if ($qr->concept)
                    <p class="text-gray-600">{{ $qr->concept }}</p>
                @endif

                <x-qr-code :value="$qr->qr_string" :image="$qr->qr_image" label="QR CoDi" />

                <p class="text-sm text-gray-500">Escanea con la app de tu banco (CoDi)</p>
                <p class="text-xs text-gray-400">IDC {{ $qr->codi_qr_id }} · Ref. {{ $qr->num_ref }}</p>
                @if ($qr->expires_at)
                    <p class="mt-1 text-sm" @if ($qr->status->isOpen()) data-expires-at="{{ $qr->expires_at->toIso8601String() }}" @endif>
                        Expira {{ $qr->expires_at->format('d/m/Y H:i') }}
                    </p>
                @endif

                <x-payment-watcher :model="$qr" :url="route('codi-qr.status', $qr)" />
            </section>

            <div class="no-print space-y-4">
                <div class="card space-y-3">
                    <h2 class="font-semibold">Acciones</h2>
                    <div class="btn-group">
                        <button type="button" class="btn" data-copy="{{ $qr->qr_string }}">Copiar qrString</button>
                        <button type="button" class="btn" data-qr-download data-filename="codi-{{ $qr->codi_qr_id }}.png">Descargar PNG</button>
                        <button type="button" class="btn" data-print>Imprimir</button>
                        <form method="POST" action="{{ route('codi-qr.refresh', $qr) }}" data-once>
                            @csrf
                            <button class="btn btn-primary" data-loading="Consultando…">Consultar pagos</button>
                        </form>
                    </div>
                    <details>
                        <summary class="cursor-pointer py-1 text-sm text-gray-600">Ver qrString</summary>
                        <textarea readonly rows="3" class="input font-mono text-xs">{{ $qr->qr_string }}</textarea>
                    </details>
                </div>

                <div class="card">
                    <dl class="dl">
                        <dt>ID local</dt><dd class="font-mono">{{ $qr->id }}</dd>
                        <dt>Creado</dt><dd>{{ $qr->created_at->format('d/m/Y H:i:s') }}</dd>
                        <dt>Cuenta destino</dt>
                        <dd>
                            @if ($qr->bankAccount)
                                <a href="{{ route('bank-accounts.show', $qr->bankAccount) }}" class="link">{{ $qr->bankAccount->alias }}</a>
                            @else
                                {{ $qr->bank_account_id ?? 'Vinculada a la API Key' }}
                            @endif
                        </dd>
                        @if ($qr->paid_at)<dt>Primer pago</dt><dd>{{ $qr->paid_at->format('d/m/Y H:i:s') }}</dd>@endif
                        <dt>Última consulta</dt><dd>{{ $qr->synced_at?->diffForHumans() ?? 'Nunca' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    @else
        <div class="card">
            <p>Este registro no tiene QR ({{ $qr->status->label() }}). Revisa el error de arriba y genera uno nuevo.</p>
        </div>
    @endif

    <section class="no-print card">
        <h2 class="mb-3 font-semibold">Pagos recibidos</h2>
        <x-transactions-table :transactions="$qr->transactions" :show-origin="false"
                              empty="Sin pagos registrados. Usa «Consultar pagos» para revisar en Pey." />
    </section>

    <div class="no-print"><x-metadata-list :metadata="$qr->metadata" /></div>
@endsection
