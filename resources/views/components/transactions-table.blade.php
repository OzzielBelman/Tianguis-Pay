@props(['transactions', 'showOrigin' => true, 'empty' => 'Sin transacciones sincronizadas.'])

@if ($transactions->isEmpty())
    <p class="text-sm text-gray-500">{{ $empty }}</p>
@else
    <div class="md:overflow-x-auto">
        <table class="table table-stack">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Monto</th>
                    <th>Estatus</th>
                    <th>Método</th>
                    @if ($showOrigin)<th>Origen</th>@endif
                    <th><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($transactions as $tx)
                    <tr>
                        <td data-label="Fecha" class="whitespace-nowrap">{{ ($tx->date_paid ?? $tx->date_created)?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td data-label="Monto" class="whitespace-nowrap font-medium md:font-normal">
                            <x-money :amount="$tx->amount" :currency="$tx->currency" />
                            @if ($tx->amount_tip > 0)
                                <span class="block text-xs font-normal text-gray-500">propina ${{ number_format((float) $tx->amount_tip, 2) }}</span>
                            @endif
                        </td>
                        <td data-label="Estatus"><x-status-badge :status="$tx->status" /></td>
                        <td data-label="Método">{{ $tx->payment_method ?? '—' }}</td>
                        @if ($showOrigin)
                            <td data-label="Origen">
                                {{ $tx->payableLabel() }}
                                @if ($url = $tx->ownerUrl())
                                    <a href="{{ $url }}" class="link text-xs">ver</a>
                                @endif
                            </td>
                        @endif
                        <td class="td-action"><a href="{{ route('transactions.show', $tx) }}" class="link">Detalle</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
