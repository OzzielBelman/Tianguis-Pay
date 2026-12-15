@props(['model'])

@if ($model->last_error_type)
    <div class="no-print rounded-md bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
        <p class="font-semibold">Último error de Pey</p>
        <p class="mt-1">{{ $model->last_error_message }}</p>
        <p class="mt-1 text-xs">
            Código: <code>{{ $model->last_error_type }}</code>
            @if ($model->last_http_status) · HTTP {{ $model->last_http_status }} @endif
            @if ($model->last_request_id) · Request ID: <code>{{ $model->last_request_id }}</code> @endif
        </p>
    </div>
@endif
