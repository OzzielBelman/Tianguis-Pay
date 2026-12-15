@props(['amount', 'currency' => 'MXN'])
<span {{ $attributes }}>${{ number_format((float) $amount, 2) }} <span class="text-xs text-gray-500">{{ $currency }}</span></span>
