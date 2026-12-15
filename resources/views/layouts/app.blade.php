<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="format-detection" content="telephone=no">
    <title>@yield('title', 'Cobros') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
    @php
        $nav = [
            'codi-qr.*' => ['codi-qr.create', 'QR CoDi'],
            'codi-push.*' => ['codi-push.create', 'Push CoDi'],
            'payment-links.*' => ['payment-links.index', 'Ligas de pago'],
            'bank-accounts.*' => ['bank-accounts.index', 'Cuentas'],
            'transactions.*' => ['transactions.index', 'Transacciones'],
        ];
    @endphp

    <header class="no-print sticky top-0 z-30 border-b border-gray-200 bg-white/95 pt-[env(safe-area-inset-top)] backdrop-blur">
        <nav class="mx-auto max-w-5xl px-4 sm:px-6" aria-label="Principal">
            <div class="flex h-14 items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="truncate text-lg font-bold text-indigo-700">{{ config('app.name') }}</a>

                <div class="hidden md:flex md:items-center md:gap-1">
                    @foreach ($nav as $pattern => [$route, $label])
                        <a href="{{ route($route) }}"
                           @if (request()->routeIs($pattern)) aria-current="page" @endif
                           @class(['rounded-md px-3 py-2 text-sm', 'bg-indigo-50 font-semibold text-indigo-700' => request()->routeIs($pattern), 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' => ! request()->routeIs($pattern)])>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <button type="button" data-nav-toggle aria-controls="mobile-nav" aria-expanded="false" aria-label="Abrir menú"
                        class="-mr-2 inline-flex h-11 w-11 items-center justify-center rounded-lg text-gray-700 hover:bg-gray-100 md:hidden">
                    <svg data-nav-icon-open class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg data-nav-icon-close class="hidden h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div id="mobile-nav" data-nav-menu class="hidden space-y-1 border-t border-gray-100 py-2 md:hidden">
                @foreach ($nav as $pattern => [$route, $label])
                    <a href="{{ route($route) }}"
                       @if (request()->routeIs($pattern)) aria-current="page" @endif
                       @class(['block rounded-lg px-3 py-3 text-base', 'bg-indigo-50 font-semibold text-indigo-700' => request()->routeIs($pattern), 'text-gray-700 hover:bg-gray-100' => ! request()->routeIs($pattern)])>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-5xl space-y-5 px-4 pb-[max(1.5rem,env(safe-area-inset-bottom))] pt-5 sm:space-y-6 sm:px-6 sm:pt-6">
        @if (session('status'))
            <div role="status" class="no-print rounded-lg bg-green-50 p-3 text-sm text-green-800 ring-1 ring-green-200">
                {{ session('status') }}
            </div>
        @endif

        @if (session('pey_error'))
            <div role="alert" class="no-print rounded-lg bg-red-50 p-4 text-red-800 ring-1 ring-red-200 [overflow-wrap:anywhere]">
                <p class="font-semibold">{{ session('pey_error.message') }}</p>
                @if (session('pey_error.detail'))
                    <p class="mt-1 text-sm">Detalle de Pey: {{ session('pey_error.detail') }}</p>
                @endif
                <p class="mt-1 text-xs text-red-700">
                    Código: <code>{{ session('pey_error.type') }}</code>
                    @if (session('pey_error.request_id'))
                        · Request ID: <code>{{ session('pey_error.request_id') }}</code>
                    @endif
                </p>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
