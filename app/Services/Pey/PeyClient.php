<?php

namespace App\Services\Pey;

use App\Services\Pey\Data\BankAccountData;
use App\Services\Pey\Data\CodiPushResult;
use App\Services\Pey\Data\CodiQrResult;
use App\Services\Pey\Data\PaymentLinkData;
use App\Services\Pey\Data\PaymentLinkResult;
use App\Services\Pey\Data\TransactionData;
use App\Services\Pey\Data\TransactionPage;
use App\Services\Pey\Exceptions\PeyApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cliente HTTP de la API de Pey (https://api.pey.mx) según pey-openapi.json.
 *
 * - Autenticación: API Key como Bearer token (solo backend).
 * - Los POST NO se reintentan: ninguno es idempotente y un reintento podría
 *   duplicar QR, push, cuentas o ligas. Los GET sí, ante red/500/503.
 * - Cualquier falla se convierte en PeyApiException; nunca se propaga un error crudo.
 */
final class PeyClient
{
    private const GET_RETRIES = 2;

    private const GET_RETRY_DELAY_MS = 300;

    public function __construct(private readonly array $config) {}

    /* ------------------------------------------------------------------ CoDi */

    /** POST /codi/qr */
    public function createCodiQr(array $payload): CodiQrResult
    {
        $data = $this->decode($this->post('/codi/qr', $payload), ['id', 'qrString']);

        return CodiQrResult::fromArray($data);
    }

    /** POST /codi/pn */
    public function createCodiPush(array $payload): CodiPushResult
    {
        $data = $this->decode($this->post('/codi/pn', $payload), ['transactionId']);

        return CodiPushResult::fromArray($data);
    }

    /* --------------------------------------------------------- Bank accounts */

    /** POST /bank-account */
    public function registerBankAccount(array $payload): BankAccountData
    {
        $data = $this->decode($this->post('/bank-account', $payload), ['id']);

        return BankAccountData::fromArray($data);
    }

    /** GET /bank-account/{id} */
    public function getBankAccount(string $id): BankAccountData
    {
        $data = $this->decode($this->get('/bank-account/'.rawurlencode($id)), ['id']);

        return BankAccountData::fromArray($data);
    }

    /* --------------------------------------------------------- Payment links */

    /** POST /payment-link/create */
    public function createPaymentLink(array $payload): PaymentLinkResult
    {
        $data = $this->decode($this->post('/payment-link/create', $payload), ['id', 'url']);

        return PaymentLinkResult::fromArray($data);
    }

    /**
     * POST /payment-link/update — solo cambia el monto, y solo si la liga está PENDING.
     *
     * @return array{id: string, amount: float}
     */
    public function updatePaymentLinkAmount(string $paymentLinkId, float $amount): array
    {
        $data = $this->decode(
            $this->post('/payment-link/update', ['paymentLinkId' => $paymentLinkId, 'amount' => $amount]),
            ['id'],
        );

        return ['id' => (string) $data['id'], 'amount' => (float) ($data['amount'] ?? $amount)];
    }

    /** GET /payment-link/{id} */
    public function getPaymentLink(string $id): PaymentLinkData
    {
        $data = $this->decode($this->get('/payment-link/'.rawurlencode($id)), ['id']);

        return PaymentLinkData::fromArray($data);
    }

    /* ---------------------------------------------------------- Transactions */

    /** GET /transaction/{id} */
    public function getTransaction(string $id): TransactionData
    {
        $data = $this->decode($this->get('/transaction/'.rawurlencode($id)), ['id']);

        return TransactionData::fromArray($data);
    }

    /** GET /transaction/api-key — 80 por página, más recientes primero. */
    public function apiKeyTransactions(?string $nextToken = null): TransactionPage
    {
        return TransactionPage::fromArray(
            $this->decode($this->get('/transaction/api-key', $this->pageQuery($nextToken))),
        );
    }

    /** GET /transaction/bank-account/{id} — solo pagadas, 80 por página. */
    public function bankAccountTransactions(string $bankAccountId, ?string $nextToken = null): TransactionPage
    {
        return TransactionPage::fromArray(
            $this->decode($this->get('/transaction/bank-account/'.rawurlencode($bankAccountId), $this->pageQuery($nextToken))),
        );
    }

    /** GET /transaction/codi/qr/{IDC} — 20 por página. El endpoint no trae payableType: se completa aquí. */
    public function codiQrTransactions(string $idc, ?string $nextToken = null): TransactionPage
    {
        return TransactionPage::fromArray(
            $this->decode($this->get('/transaction/codi/qr/'.rawurlencode($idc), $this->pageQuery($nextToken))),
            ['payableType' => 'API_CODI_QR', 'payableId' => $idc],
        );
    }

    /* -------------------------------------------------------------- Internos */

    private function http(): PendingRequest
    {
        if (blank($this->config['api_key'] ?? null)) {
            throw PeyApiException::misconfigured();
        }

        return Http::baseUrl(rtrim((string) $this->config['base_url'], '/'))
            ->withToken((string) $this->config['api_key'])
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) ($this->config['connect_timeout'] ?? 5))
            ->timeout((int) ($this->config['timeout'] ?? 20));
    }

    private function post(string $uri, array $payload): Response
    {
        return $this->send(fn () => $this->http()->post($uri, $payload));
    }

    private function get(string $uri, array $query = []): Response
    {
        return $this->send(fn () => $this->http()
            ->retry(self::GET_RETRIES, self::GET_RETRY_DELAY_MS, function (Throwable $e) {
                return $e instanceof ConnectionException
                    || ($e instanceof RequestException && in_array($e->response->status(), [500, 503], true));
            }, throw: false)
            ->get($uri, $query));
    }

    /** @param callable(): Response $request */
    private function send(callable $request): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException $e) {
            throw PeyApiException::connection($e);
        }

        if ($response->failed()) {
            throw PeyApiException::fromResponse($response);
        }

        return $response;
    }

    /** @param string[] $required llaves que deben venir con valor */
    private function decode(Response $response, array $required = []): array
    {
        $data = $response->json();

        if (! is_array($data)) {
            throw PeyApiException::unexpected($response, 'El body de la respuesta no es JSON');
        }

        foreach ($required as $key) {
            if (blank($data[$key] ?? null)) {
                throw PeyApiException::unexpected($response, "La respuesta no incluye `{$key}`");
            }
        }

        return $data;
    }

    private function pageQuery(?string $nextToken): array
    {
        return $nextToken !== null ? ['nextToken' => $nextToken] : [];
    }
}
