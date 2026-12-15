@extends('layouts.app')
@section('title', 'Push CoDi')

@section('content')
    <x-page-header title="Cobro por push CoDi" :subtitle="$push->codi_id ? 'Folio CoDi ' . $push->codi_id : null">
        <x-status-badge :status="$push->status" class="self-center text-sm" />
        <a href="{{ route('codi-push.create') }}" class="btn">Nuevo cobro</a>
    </x-page-header>

    <x-pey-error-info :model="$push" />

    <div class="grid gap-6 md:grid-cols-2">
        <section class="card text-center">
            <p class="text-2xl font-bold sm:text-3xl"><x-money :amount="$push->amount" /></p>
            @if ($push->concept)<p class="text-gray-600">{{ $push->concept }}</p>@endif
            <p class="mt-3 text-sm text-gray-500">Enviado al teléfono</p>
            <p class="font-mono text-lg">{{ $push->masked_phone }}</p>
            @if ($push->expires_at)
                <p class="mt-3 text-sm" @if ($push->status->isOpen()) data-expires-at="{{ $push->expires_at->toIso8601String() }}" @endif>
                    Expira {{ $push->expires_at->format('d/m/Y H:i') }}
                </p>
            @endif

            <x-payment-watcher :model="$push" :url="route('codi-push.status', $push)" />
            @if ($push->transaction_id)
                <form method="POST" action="{{ route('codi-push.refresh', $push) }}" data-once class="mt-4">
                    @csrf
                    <button class="btn btn-primary" data-loading="Consultando…">Consultar pago</button>
                </form>
            @endif
        </section>

        <section class="card">
            <dl class="dl">
                <dt>ID local</dt><dd class="font-mono">{{ $push->id }}</dd>
                <dt>Transacción Pey</dt><dd class="font-mono">{{ $push->transaction_id ?? '—' }}</dd>
                <dt>Folio CoDi</dt><dd class="font-mono">{{ $push->codi_id ?? '—' }}</dd>
                <dt>Referencia</dt><dd>{{ $push->num_ref }}</dd>
                <dt>Cuenta destino</dt>
                <dd>
                    @if ($push->bankAccount)
                        <a href="{{ route('bank-accounts.show', $push->bankAccount) }}" class="link">{{ $push->bankAccount->alias }}</a>
                    @else
                        {{ $push->bank_account_id ?? 'Vinculada a la API Key' }}
                    @endif
                </dd>
                <dt>Enviada</dt><dd>{{ $push->created_at->format('d/m/Y H:i:s') }}</dd>
                @if ($push->paid_at)<dt>Pagada</dt><dd>{{ $push->paid_at->format('d/m/Y H:i:s') }}</dd>@endif
                <dt>Última consulta</dt><dd>{{ $push->synced_at?->diffForHumans() ?? 'Nunca' }}</dd>
            </dl>
        </section>
    </div>

    <section class="card">
        <h2 class="mb-3 font-semibold">Transacción</h2>
        <x-transactions-table :transactions="$push->transactions" :show-origin="false" />
    </section>

    <x-metadata-list :metadata="$push->metadata" />
@endsection
