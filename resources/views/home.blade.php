@extends('layouts.app')
@section('title', 'Inicio')

@section('content')
    <x-page-header title="Cobros con Pey" subtitle="CoDi QR, notificaciones push y ligas de pago">
        <a href="{{ route('codi-qr.create') }}" class="btn btn-primary">Cobro rápido con QR</a>
        <a href="{{ route('codi-push.create') }}" class="btn">Cobrar por push</a>
        <a href="{{ route('payment-links.create') }}" class="btn">Nueva liga</a>
    </x-page-header>

    @unless ($hasApiKey)
        <div role="alert" class="rounded-md bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
            Falta configurar <code>PEY_API_KEY</code> en el archivo <code>.env</code>. Sin ella, todas las llamadas a Pey fallarán.
        </div>
    @endunless

    {{-- Móvil: "Cobrado hoy" a lo ancho + 2×2 · Tablet: destacado + 4 en fila · Escritorio: 5 en fila --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4 lg:grid-cols-5">
        <div class="card col-span-2 p-4 ring-indigo-200 sm:col-span-4 sm:p-4 lg:order-last lg:col-span-1">
            <p class="text-xs uppercase tracking-wide text-indigo-700">Cobrado hoy</p>
            <p class="mt-1 text-2xl font-bold [overflow-wrap:anywhere]"><x-money :amount="$paidToday" /></p>
        </div>
        @foreach ($stats as $label => $value)
            <div class="card p-4 sm:p-4">
                <p class="text-xs uppercase tracking-wide text-gray-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <section class="card">
        <div class="section-header">
            <h2 class="font-semibold">Transacciones recientes</h2>
            <form method="POST" action="{{ route('transactions.sync') }}" data-once>
                @csrf
                <button class="btn" data-loading="Sincronizando…">Sincronizar con Pey</button>
            </form>
        </div>
        <x-transactions-table :transactions="$recentTransactions" />
    </section>
@endsection
