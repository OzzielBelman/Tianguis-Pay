@extends('layouts.app')
@section('title', 'Push CoDi')

@section('content')
    <x-page-header title="Cobros por notificación push" subtitle="Solicitudes de pago enviadas al teléfono del pagador">
        <a href="{{ route('codi-push.create') }}" class="btn btn-primary">Nuevo cobro push</a>
    </x-page-header>

    <div class="card p-0 md:overflow-x-auto">
        @if ($pushes->isEmpty())
            <p class="p-4 text-sm text-gray-500 sm:p-6">Aún no hay solicitudes enviadas.</p>
        @else
            <table class="table table-stack">
                <thead>
                    <tr><th>Enviada</th><th>Monto</th><th>Teléfono</th><th>Concepto</th><th>Estatus</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($pushes as $push)
                        <tr>
                            <td data-label="Enviada" class="whitespace-nowrap">{{ $push->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Monto" class="whitespace-nowrap font-medium md:font-normal"><x-money :amount="$push->amount" /></td>
                            <td data-label="Teléfono" class="font-mono">{{ $push->masked_phone }}</td>
                            <td data-label="Concepto">{{ $push->concept ?? '—' }}</td>
                            <td data-label="Estatus"><x-status-badge :status="$push->status" /></td>
                            <td class="td-action"><a href="{{ route('codi-push.show', $push) }}" class="link">Ver</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{ $pushes->links() }}
@endsection
