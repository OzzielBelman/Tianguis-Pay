@extends('layouts.app')
@section('title', 'Ligas de pago')

@section('content')
    <x-page-header title="Ligas de pago" subtitle="Páginas de pago de Pey (CoDi y tarjeta)">
        <a href="{{ route('payment-links.create') }}" class="btn btn-primary">Nueva liga</a>
    </x-page-header>

    <div class="card p-0 md:overflow-x-auto">
        @if ($links->isEmpty())
            <p class="p-4 text-sm text-gray-500 sm:p-6">Aún no hay ligas de pago.</p>
        @else
            <table class="table table-stack">
                <thead>
                    <tr><th>Creada</th><th>Monto</th><th>Restante</th><th>Referencia</th><th>Estatus</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($links as $link)
                        <tr>
                            <td data-label="Creada" class="whitespace-nowrap">{{ $link->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Monto" class="whitespace-nowrap font-medium md:font-normal"><x-money :amount="$link->amount" /></td>
                            <td data-label="Restante" class="whitespace-nowrap">@if ($link->remaining_amount !== null)<x-money :amount="$link->remaining_amount" />@else — @endif</td>
                            <td data-label="Referencia">{{ $link->client_reference_id ?? '—' }}</td>
                            <td data-label="Estatus"><x-status-badge :status="$link->status" /></td>
                            <td class="td-action"><a href="{{ route('payment-links.show', $link) }}" class="link">Ver</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{ $links->links() }}
@endsection
