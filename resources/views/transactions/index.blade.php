@extends('layouts.app')
@section('title', 'Transacciones')

@section('content')
    <x-page-header title="Transacciones" subtitle="Copia local de las transacciones de Pey">
        <form method="POST" action="{{ route('transactions.sync') }}" data-once>
            @csrf
            <button class="btn btn-primary" data-loading="Sincronizando…">Sincronizar API Key</button>
        </form>
    </x-page-header>

    <form method="GET" class="card grid grid-cols-2 gap-3 p-4 sm:flex sm:flex-wrap sm:items-end sm:gap-4 sm:p-4">
        <div class="min-w-0">
            <label for="status" class="label">Estatus</label>
            <select id="status" name="status" class="input">
                <option value="">Todos</option>
                @foreach (\App\Enums\TransactionStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected(($filters['status'] ?? null) === $case->value)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-0">
            <label for="payable_type" class="label">Origen</label>
            <select id="payable_type" name="payable_type" class="input">
                <option value="">Todos</option>
                @foreach (\App\Enums\PayableType::cases() as $case)
                    <option value="{{ $case->value }}" @selected(($filters['payable_type'] ?? null) === $case->value)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn col-span-2 sm:col-span-1">Filtrar</button>
    </form>

    <div class="card">
        <x-transactions-table :transactions="$transactions" />
    </div>

    {{ $transactions->links() }}
@endsection
