{{--
    Verificación automática del pago: mientras el cobro está abierto, pey.js consulta
    $url cada pocos segundos y recarga la página en cuanto cambia el estatus.
--}}
@props(['url', 'model'])

@if ($model->status->isOpen())
    <div data-payment-watch data-status-url="{{ $url }}" role="status" aria-live="polite"
         class="no-print mt-4 flex items-center justify-center gap-2 rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800 ring-1 ring-blue-200">
        <span data-watch-dot class="relative flex h-2.5 w-2.5 shrink-0" aria-hidden="true">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-blue-400 opacity-75"></span>
            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-blue-500"></span>
        </span>
        <span data-watch-text>Esperando pago… se verifica automáticamente</span>
    </div>
@endif
