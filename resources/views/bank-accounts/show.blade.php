@extends('layouts.app')
@section('title', $account->alias)

@section('content')
    <x-page-header :title="$account->alias" :subtitle="$account->name">
        <x-status-badge :status="$account->status" class="self-center text-sm" />
        @if ($account->pey_id)
            <form method="POST" action="{{ route('bank-accounts.refresh', $account) }}" data-once>
                @csrf
                <button class="btn" data-loading="Consultando…">Consultar estatus</button>
            </form>
        @endif
    </x-page-header>

    <x-pey-error-info :model="$account" />

    @if ($account->status === \App\Enums\BankAccountStatus::Error && $account->codi_error_message)
        <div class="rounded-md bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-200">
            <p class="font-semibold">Banxico rechazó el registro CoDi</p>
            <p>{{ $account->codi_error_message }}</p>
        </div>
    @elseif ($account->status->isAwaitingActivation())
        <div class="rounded-md bg-yellow-50 p-4 text-sm text-yellow-900 ring-1 ring-yellow-200">
            La cuenta aún no puede recibir pagos. Banxico tarda hasta 5 días hábiles; el comando <code>pey:sync</code> revisa su estatus automáticamente.
        </div>
    @endif

    <section class="card">
        <dl class="dl">
            <dt>ID en Pey</dt>
            <dd class="font-mono">
                {{ $account->pey_id ?? '—' }}
                @if ($account->pey_id)
                    <button type="button" class="link ml-2 text-xs" data-copy="{{ $account->pey_id }}">Copiar</button>
                @endif
            </dd>
            <dt>CLABE</dt><dd class="font-mono">{{ $account->masked_clabe }}</dd>
            <dt>Tipo</dt><dd>{{ $account->entity?->label() }}</dd>
            <dt>RFC</dt><dd>{{ $account->tax_id ?? '—' }}</dd>
            <dt>Registrada en Pey</dt><dd>{{ $account->pey_created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
            <dt>Última consulta</dt><dd>{{ $account->synced_at?->diffForHumans() ?? 'Nunca' }}</dd>
        </dl>
        @if ($account->status === \App\Enums\BankAccountStatus::Active)
            <div class="btn-group mt-4">
                <a href="{{ route('codi-qr.create') }}" class="btn btn-primary">Cobrar con QR</a>
                <a href="{{ route('codi-push.create') }}" class="btn">Cobrar por push</a>
            </div>
        @endif
    </section>

    <section class="card">
        <div class="section-header">
            <h2 class="font-semibold">Pagos recibidos en esta cuenta</h2>
            @if ($account->pey_id)
                <form method="POST" action="{{ route('bank-accounts.transactions', $account) }}" data-once>
                    @csrf
                    <button class="btn" data-loading="Sincronizando…">Sincronizar pagos</button>
                </form>
            @endif
        </div>
        <x-transactions-table :transactions="$transactions" />
    </section>
@endsection
