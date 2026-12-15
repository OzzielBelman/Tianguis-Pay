<?php

namespace App\Providers;

use App\Models\CodiPushNotification;
use App\Models\CodiQr;
use App\Models\PaymentLink;
use App\Services\Pey\PeyClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PeyClient::class, fn () => new PeyClient(config('services.pey')));
    }

    public function boot(): void
    {
        // Alias estables en pey_transactions.transactionable_type (no el FQCN).
        Relation::morphMap([
            'codi_qr' => CodiQr::class,
            'codi_push' => CodiPushNotification::class,
            'payment_link' => PaymentLink::class,
        ]);

        // Protege la cuota de Pey (CALL_LIMIT_REACHED) frente a doble clic o abuso.
        RateLimiter::for('pey-write', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('pey-read', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        // Verificación automática (cada 5 s por pestaña); separada para no agotar los botones "Consultar…".
        RateLimiter::for('pey-status', fn (Request $request) => Limit::perMinute(40)->by($request->user()?->id ?: $request->ip()));
    }
}
