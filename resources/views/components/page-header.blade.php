@props(['title', 'subtitle' => null])

<div class="no-print flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
    <div class="min-w-0">
        <h1 class="text-xl font-bold leading-tight sm:text-2xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-0.5 text-sm text-gray-500 [overflow-wrap:anywhere]">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="page-actions">{{ $slot }}</div>
    @endif
</div>
