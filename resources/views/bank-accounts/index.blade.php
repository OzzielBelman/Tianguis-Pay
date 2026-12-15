@extends('layouts.app')
@section('title', 'Cuentas bancarias')

@section('content')
    <x-page-header title="Cuentas bancarias" subtitle="CLABEs registradas en Pey para recibir pagos CoDi">
        <a href="{{ route('bank-accounts.create') }}" class="btn btn-primary">Registrar cuenta</a>
    </x-page-header>

    <div class="card p-0 md:overflow-x-auto">
        @if ($accounts->isEmpty())
            <p class="p-4 text-sm text-gray-500 sm:p-6">No hay cuentas registradas. Si no indicas una cuenta, los cobros van a la cuenta CoDi vinculada a la API Key.</p>
        @else
            <table class="table table-stack">
                <thead>
                    <tr><th>Alias</th><th>Titular</th><th>CLABE</th><th>ID Pey</th><th>Estatus CoDi</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($accounts as $account)
                        <tr>
                            <td data-label="Alias" class="font-medium md:font-normal">{{ $account->alias }}</td>
                            <td data-label="Titular">{{ $account->name }}</td>
                            <td data-label="CLABE" class="font-mono">{{ $account->masked_clabe }}</td>
                            <td data-label="ID Pey" class="font-mono text-xs">{{ $account->pey_id ?? '—' }}</td>
                            <td data-label="Estatus CoDi"><x-status-badge :status="$account->status" /></td>
                            <td class="td-action"><a href="{{ route('bank-accounts.show', $account) }}" class="link">Ver</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{ $accounts->links() }}

    <form method="POST" action="{{ route('bank-accounts.import') }}" data-once class="card space-y-3">
        @csrf
        <h2 class="font-semibold">Importar cuenta existente</h2>
        <p class="text-sm text-gray-600">Si la cuenta ya se registró en Pey con esta API Key (por ejemplo, desde otro sistema), tráela con su ID.</p>
        <div class="flex flex-col gap-2 sm:flex-row">
            <input name="pey_id" value="{{ old('pey_id') }}" maxlength="26" placeholder="01HXYZ…" aria-label="ID de la cuenta en Pey"
                   class="input mt-0 font-mono sm:max-w-sm" autocapitalize="characters" autocomplete="off" required>
            <button class="btn btn-mobile-block" data-loading="Importando…">Importar</button>
        </div>
        <x-field-error name="pey_id" />
    </form>
@endsection
