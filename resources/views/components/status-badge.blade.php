@props(['status'])

@if ($status instanceof \App\Enums\Contracts\HasBadge)
    <span {{ $attributes->class(['badge', $status->badgeClasses()]) }}>{{ $status->label() }}</span>
@else
    <span {{ $attributes->class(['badge bg-gray-100 text-gray-700']) }}>{{ $status ?? '—' }}</span>
@endif
