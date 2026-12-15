@extends('layouts.app')
@section('title', 'QR CoDi')

@section('content')
    <x-page-header title="QR CoDi" subtitle="Historial de códigos generados">
        <a href="{{ route('codi-qr.create') }}" class="btn btn-primary">Nuevo QR</a>
    </x-page-header>

    <div class="card p-0 md:overflow-x-auto">
        @if ($qrs->isEmpty())
            <p class="p-4 text-sm text-gray-500 sm:p-6">Aún no hay QR generados.</p>
        @else
            <table class="table table-stack">
                <thead>
                    <tr><th>Creado</th><th>Monto</th><th>Concepto</th><th>IDC</th><th>Estatus</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($qrs as $qr)
                        <tr>
                            <td data-label="Creado" class="whitespace-nowrap">{{ $qr->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Monto" class="whitespace-nowrap font-medium md:font-normal">@if ($qr->isOpenAmount()) Monto libre @else <x-money :amount="$qr->amount" /> @endif</td>
                            <td data-label="Concepto">{{ $qr->concept ?? '—' }}</td>
                            <td data-label="IDC" class="font-mono text-xs">{{ $qr->codi_qr_id ?? '—' }}</td>
                            <td data-label="Estatus"><x-status-badge :status="$qr->status" /></td>
                            <td class="td-action"><a href="{{ route('codi-qr.show', $qr) }}" class="link">Ver</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{ $qrs->links() }}
@endsection
