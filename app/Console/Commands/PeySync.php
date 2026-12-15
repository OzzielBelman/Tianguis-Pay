<?php

namespace App\Console\Commands;

use App\Models\BankAccount;
use App\Models\CodiPushNotification;
use App\Models\CodiQr;
use App\Models\PaymentLink;
use App\Services\Pey\BankAccountService;
use App\Services\Pey\CodiPushService;
use App\Services\Pey\CodiQrService;
use App\Services\Pey\Exceptions\PeyApiException;
use App\Services\Pey\PaymentLinkService;
use App\Services\Pey\TransactionSyncService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Sustituye a los webhooks (el spec no define ninguno): consulta en Pey los registros
 * abiertos y actualiza su estatus. Se programa en routes/console.php.
 */
class PeySync extends Command
{
    protected $signature = 'pey:sync
        {--only= : qr,push,links,accounts,transactions (separados por coma)}
        {--limit=50 : Máximo de registros por tipo}';

    protected $description = 'Sincroniza con Pey el estatus de QR, push, ligas, cuentas y transacciones';

    public function handle(
        CodiQrService $qrs,
        CodiPushService $pushes,
        PaymentLinkService $links,
        BankAccountService $accounts,
        TransactionSyncService $transactions,
    ): int {
        $only = array_filter(explode(',', (string) $this->option('only')));
        $enabled = fn (string $key) => $only === [] || in_array($key, $only, true);
        $limit = max(1, (int) $this->option('limit'));

        try {
            if ($enabled('qr')) {
                $this->syncEach('QR CoDi', CodiQr::open()->oldest('synced_at'), $limit, fn (CodiQr $m) => $qrs->syncStatus($m));
            }
            if ($enabled('push')) {
                $this->syncEach('Push CoDi', CodiPushNotification::open()->oldest('synced_at'), $limit, fn (CodiPushNotification $m) => $pushes->syncStatus($m));
            }
            if ($enabled('links')) {
                $this->syncEach('Ligas de pago', PaymentLink::open()->oldest('synced_at'), $limit, fn (PaymentLink $m) => $links->refresh($m));
            }
            if ($enabled('accounts')) {
                $this->syncEach('Cuentas', BankAccount::awaitingActivation()->oldest('synced_at'), $limit, fn (BankAccount $m) => $accounts->refresh($m));
            }
            if ($enabled('transactions')) {
                $count = $transactions->syncApiKey(maxPages: 1);
                $this->info("Transacciones de la API Key: {$count} sincronizadas.");
            }
        } catch (PeyApiException $e) {
            $this->error($e->isRateLimited()
                ? 'Pey respondió CALL_LIMIT_REACHED: se detiene la sincronización hasta la próxima corrida.'
                : "Error de Pey: {$e->errorType} {$e->requestId}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Sincroniza registro por registro; un error en uno no detiene a los demás,
     * salvo el límite de llamadas (429), que aborta todo para no gastar más cuota.
     */
    private function syncEach(string $label, Builder $query, int $limit, callable $sync): void
    {
        $ok = 0;
        $failed = 0;

        $query->limit($limit)->get()->each(function (Model $model) use ($sync, &$ok, &$failed) {
            try {
                $sync($model);
                $ok++;
            } catch (PeyApiException $e) {
                if ($e->isRateLimited()) {
                    throw $e;
                }
                $failed++;
                $this->warn("  {$model->getKey()}: {$e->errorType} {$e->requestId}");
            }
        });

        $this->info("{$label}: {$ok} sincronizados, {$failed} con error.");
    }
}
