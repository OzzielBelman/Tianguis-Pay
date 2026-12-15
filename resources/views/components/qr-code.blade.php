{{-- Muestra el PNG de Pey si existe; si no, dibuja el QR en el navegador desde $value. --}}
@props(['value', 'image' => null, 'label' => 'Código QR'])

<div class="my-4 flex justify-center">
    @if ($image)
        <img data-qr-image src="data:image/png;base64,{{ $image }}" alt="{{ $label }}" width="320" height="320" class="qr-media">
    @else
        <canvas data-qr-canvas data-qr-value="{{ $value }}" width="320" height="320" role="img" aria-label="{{ $label }}" class="qr-media"></canvas>
    @endif
</div>
