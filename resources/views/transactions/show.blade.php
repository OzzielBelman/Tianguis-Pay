@extends('layouts.app')
@section('title', 'Transacción')

@section('content')
    <x-page-header title="Transacción" :subtitle="$tx->pey_id">
        <x-status-badge :status="$tx->status" class="self-center text-sm" />
        <form method="POST" action="{{ route('transactions.refresh', $tx) }}" data-once>
            @csrf
            <button class="btn" data-loading="Consultando…">Actualizar desde Pey</button>
        </form>
    </x-page-header>

    <section class="card">
        <dl class="dl">
            <dt>Monto total</dt><dd><x-money :amount="$tx->amount" :currency="$tx->currency" /></dd>
            @if ($tx->amount_base !== null)<dt>Base</dt><dd><x-money :amount="$tx->amount_base" /></dd>@endif
            @if ($tx->amount_tip > 0)<dt>Propina</dt><dd><x-money :amount="$tx->amount_tip" /></dd>@endif
            @if ($tx->amount_fee > 0)<dt>Comisión al pagador</dt><dd><x-money :amount="$tx->amount_fee" /></dd>@endif
            @if ($tx->application_fee !== null)<dt>Application fee</dt><dd><x-money :amount="$tx->application_fee" /></dd>@endif
            <dt>Método</dt><dd>{{ $tx->payment_method ?? '—' }}</dd>
            <dt>Origen</dt>
            <dd>
                {{ $tx->payableLabel() }} <span class="font-mono text-xs">{{ $tx->payable_id }}</span>
                @if ($url = $tx->ownerUrl())
                    <a href="{{ $url }}" class="link ml-1">ver registro local</a>
                @endif
            </dd>
            @if ($tx->bankAccount)
                <dt>Cuenta</dt><dd><a href="{{ route('bank-accounts.show', $tx->bankAccount) }}" class="link">{{ $tx->bankAccount->alias }}</a></dd>
            @endif
            <dt>Descripción</dt><dd>{{ $tx->description ?? '—' }}</dd>
            <dt>Creada</dt><dd>{{ $tx->date_created?->format('d/m/Y H:i:s') ?? '—' }}</dd>
            <dt>Pagada</dt><dd>{{ $tx->date_paid?->format('d/m/Y H:i:s') ?? '—' }}</dd>
            <dt>Sincronizada</dt><dd>{{ $tx->synced_at?->diffForHumans() ?? '—' }}</dd>
        </dl>
    </section>

    <x-metadata-list :metadata="$tx->metadata" title="Metadata de la transacción" />
@endsection
