<?php

namespace Tests\Feature\Pey;

use App\Enums\CodiPushStatus;
use App\Enums\CodiQrStatus;
use App\Models\CodiPushNotification;
use App\Models\CodiQr;
use App\Models\PeyTransaction;
use App\Services\Pey\PeyClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TransactionSyncTest extends TestCase
{
    use RefreshDatabase;

    private function apiKeyPage(): array
    {
        return [
            'items' => [
                ['id' => 'TX1', 'status' => 'PAID', 'amount' => 100, 'payableType' => 'API_CODI_QR', 'payableId' => 'IDC1',
                    'paymentMethod' => 'CODI', 'dateCreated' => 1704067200, 'datePaid' => 1704067200,
                    'metadata' => ['trackingKey' => '0192191042', 'externalMetadata' => ['orderId' => '1']]],
                ['id' => 'TX2', 'status' => 'PENDING', 'amount' => 50, 'payableType' => 'API_CODI_PN', 'payableId' => '12345678901234567890'],
                ['id' => 'TX3', 'status' => 'PAID', 'amount' => 80, 'payableType' => 'PAYMENT_LINK', 'payableId' => 'NOPE', 'paymentMethod' => 'CARD'],
            ],
            'nextToken' => null,
        ];
    }

    public function test_api_key_sync_upserts_and_links_owners(): void
    {
        $qr = CodiQr::create(['amount' => 100, 'num_ref' => '0', 'status' => CodiQrStatus::Created, 'codi_qr_id' => 'IDC1']);
        $push = CodiPushNotification::create([
            'amount' => 50, 'phone_number' => '5512345678', 'num_ref' => '0', 'status' => CodiPushStatus::Sent,
            'transaction_id' => 'TX2', 'codi_id' => '12345678901234567890',
        ]);

        Http::fake(['api.pey.mx/transaction/api-key*' => Http::response($this->apiKeyPage())]);

        $this->post(route('transactions.sync'))->assertSessionHas('status');
        $this->post(route('transactions.sync')); // idempotente

        $this->assertSame(3, PeyTransaction::count());
        $this->assertTrue(PeyTransaction::where('pey_id', 'TX1')->sole()->transactionable->is($qr));
        $this->assertTrue(PeyTransaction::where('pey_id', 'TX2')->sole()->transactionable->is($push));
        $this->assertNull(PeyTransaction::where('pey_id', 'TX3')->sole()->transactionable);

        $this->get(route('transactions.index', ['status' => 'PAID']))->assertOk()->assertSee('Liga de pago')->assertDontSee('Push CoDi</td>', false);
        $this->get(route('transactions.show', PeyTransaction::where('pey_id', 'TX1')->sole()))
            ->assertOk()->assertSee('ver registro local')->assertSee('trackingKey');
    }

    public function test_get_requests_are_retried_on_503(): void
    {
        Http::fake(['api.pey.mx/transaction/api-key*' => Http::sequence()
            ->push($this->peyError('SERVICE_UNAVAILABLE'), 503)
            ->push($this->apiKeyPage())]);

        $this->post(route('transactions.sync'))->assertSessionHas('status');

        Http::assertSentCount(2);
        $this->assertSame(3, PeyTransaction::count());
    }

    public function test_sync_command_stops_on_rate_limit(): void
    {
        CodiQr::create(['amount' => 1, 'num_ref' => '0', 'status' => CodiQrStatus::Created, 'codi_qr_id' => 'A']);
        CodiQr::create(['amount' => 1, 'num_ref' => '0', 'status' => CodiQrStatus::Created, 'codi_qr_id' => 'B']);

        Http::fake(['api.pey.mx/*' => Http::response($this->peyError('CALL_LIMIT_REACHED'), 429)]);

        $this->artisan('pey:sync')->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_sync_command_runs_all_sections(): void
    {
        Http::fake(['api.pey.mx/transaction/api-key*' => Http::response(['items' => [], 'nextToken' => null])]);

        $this->artisan('pey:sync')->assertSuccessful()->expectsOutputToContain('Transacciones de la API Key: 0');
    }

    public function test_missing_api_key_is_reported_cleanly(): void
    {
        config(['services.pey.api_key' => null]);
        $this->app->forgetInstance(PeyClient::class);

        $this->post(route('codi-qr.store'), ['amount' => 10])->assertSessionHas('pey_error.type', 'MISCONFIGURED');
        $this->get(route('home'))->assertOk()->assertSee('PEY_API_KEY');
    }
}
