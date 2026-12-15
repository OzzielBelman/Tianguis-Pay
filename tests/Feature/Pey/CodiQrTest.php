<?php

namespace Tests\Feature\Pey;

use App\Enums\CodiQrStatus;
use App\Enums\TransactionStatus;
use App\Models\CodiQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CodiQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_qr_and_persists_response(): void
    {
        Http::fake(['api.pey.mx/codi/qr' => Http::response([
            'id' => 'AB12CD34EF',
            'qrString' => '{"TYP":1,"v":"01","ic":0,"IDC":"AB12CD34EF"}',
        ], 201)]);

        $response = $this->post(route('codi-qr.store'), [
            'amount' => '150.50',
            'concept' => 'Orden 12345',
            'expiration' => 600,
        ]);

        $qr = CodiQr::sole();
        $response->assertRedirect(route('codi-qr.show', $qr));

        $this->assertSame(CodiQrStatus::Created, $qr->status);
        $this->assertSame('AB12CD34EF', $qr->codi_qr_id);
        $this->assertNotNull($qr->expires_at);
        $this->assertNull($qr->qr_image);

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'https://api.pey.mx/codi/qr'
            && $r->hasHeader('Authorization', 'Bearer test-key')
            && $r['amount'] === 150.5
            && $r['numRef'] === '0'
            && $r['expiration'] === 600
            && $r['generateImage'] === false
            && $r['concept'] === 'Orden 12345'
            && ! isset($r['metadata'])
            && ! isset($r['bankAccountId']));
    }

    public function test_sends_metadata_as_json_object(): void
    {
        Http::fake(['api.pey.mx/codi/qr' => Http::response(['id' => 'X1', 'qrString' => 'q'], 201)]);

        $this->post(route('codi-qr.store'), [
            'amount' => 0,
            'metadata' => [
                ['key' => 'orderId', 'value' => '123'],
                ['key' => '', 'value' => ''], // fila vacía: se ignora
            ],
        ])->assertSessionHasNoErrors();

        Http::assertSent(function (Request $r) {
            return str_contains($r->body(), '"metadata":{"orderId":"123"}');
        });
    }

    public function test_pey_error_marks_failed_and_shows_message(): void
    {
        Http::fake(['api.pey.mx/codi/qr' => Http::response(
            $this->peyError('INVALID_STATE', 'API key does not have CoDi enabled', 'req-1'), 400,
        )]);

        $this->from(route('codi-qr.create'))
            ->post(route('codi-qr.store'), ['amount' => 10])
            ->assertRedirect(route('codi-qr.create'))
            ->assertSessionHas('pey_error.type', 'INVALID_STATE')
            ->assertSessionHas('pey_error.request_id', 'req-1')
            ->assertSessionHasInput('amount');

        $qr = CodiQr::sole();
        $this->assertSame(CodiQrStatus::Failed, $qr->status);
        $this->assertSame('INVALID_STATE', $qr->last_error_type);
        $this->assertSame(400, $qr->last_http_status);
        $this->assertSame('req-1', $qr->last_request_id);
    }

    public function test_timeout_is_not_retried_and_marks_failed(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));

        $this->post(route('codi-qr.store'), ['amount' => 10])
            ->assertSessionHas('pey_error.type', 'CONNECTION_ERROR');

        $this->assertSame(CodiQrStatus::Failed, CodiQr::sole()->status);
    }

    public function test_server_error_is_not_retried(): void
    {
        Http::fake(['api.pey.mx/codi/qr' => Http::response($this->peyError('INTERNAL_SERVER_ERROR'), 500)]);

        $this->post(route('codi-qr.store'), ['amount' => 10]);

        Http::assertSentCount(1);
    }

    public function test_validates_contract_rules_before_calling_pey(): void
    {
        $this->post(route('codi-qr.store'), [
            'amount' => -1,
            'concept' => str_repeat('a', 41),
            'expiration' => 120,
            'num_ref' => '12345678',
            'bank_account_id' => 'no-es-ulid',
            'metadata' => [['key' => str_repeat('k', 41), 'value' => 'v']],
        ])->assertSessionHasErrors([
            'amount', 'concept', 'expiration', 'num_ref', 'bank_account_id', 'metadata.0.key',
        ]);

        $this->assertSame(0, CodiQr::count());
        Http::assertNothingSent();
    }

    public function test_accepts_zero_amount_and_zero_expiration(): void
    {
        Http::fake(['api.pey.mx/codi/qr' => Http::response(['id' => 'X1', 'qrString' => 'q'], 201)]);

        $this->post(route('codi-qr.store'), ['amount' => 0, 'expiration' => 0])->assertSessionHasNoErrors();

        $qr = CodiQr::sole();
        $this->assertTrue($qr->isOpenAmount());
        $this->assertNull($qr->expires_at);
    }

    public function test_sync_marks_paid_and_links_transactions(): void
    {
        $qr = CodiQr::create([
            'amount' => 100, 'expiration' => 0, 'num_ref' => '0', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'AB12CD34EF', 'qr_string' => 'q',
        ]);

        Http::fake(['api.pey.mx/transaction/codi/qr/AB12CD34EF*' => Http::response([
            'items' => [
                ['id' => '01HXYZTXN1234567890ABCDE01', 'status' => 'PENDING', 'amount' => 100, 'dateCreated' => 1704067300],
                ['id' => '01HXYZTXN1234567890ABCDE00', 'status' => 'PAID', 'amount' => 100,
                    'amountBreakdown' => ['base' => 100], 'currency' => 'MXN', 'paymentMethod' => 'CODI',
                    'dateCreated' => 1704067200, 'datePaid' => 1704067210],
            ],
            'nextToken' => null,
        ])]);

        $this->post(route('codi-qr.refresh', $qr))->assertSessionHas('status');

        $qr->refresh();
        $this->assertSame(CodiQrStatus::Paid, $qr->status);
        $this->assertSame(1704067210, $qr->paid_at->timestamp);
        $this->assertCount(2, $qr->transactions);

        $paid = $qr->transactions->firstWhere('status', TransactionStatus::Paid);
        $this->assertSame('API_CODI_QR', $paid->payable_type);
        $this->assertSame('AB12CD34EF', $paid->payable_id);
    }

    public function test_sync_marks_expired_when_unpaid(): void
    {
        $qr = CodiQr::create([
            'amount' => 100, 'expiration' => 360, 'num_ref' => '0', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'EXP1', 'qr_string' => 'q', 'expires_at' => now()->subMinute(),
        ]);

        Http::fake(['api.pey.mx/transaction/codi/qr/EXP1*' => Http::response(['items' => [], 'nextToken' => null])]);

        $this->post(route('codi-qr.refresh', $qr));

        $this->assertSame(CodiQrStatus::Expired, $qr->fresh()->status);
    }

    public function test_status_endpoint_detects_payment_automatically(): void
    {
        $qr = CodiQr::create([
            'amount' => 10, 'expiration' => 600, 'num_ref' => '0', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'LIVE1', 'qr_string' => 'q', 'expires_at' => now()->addMinutes(5),
        ]);

        Http::fake(['api.pey.mx/transaction/codi/qr/LIVE1*' => Http::response([
            'items' => [['id' => '01HXYZTXN1234567890ABCDE09', 'status' => 'PAID', 'amount' => 10,
                'paymentMethod' => 'CODI', 'dateCreated' => 1704067200, 'datePaid' => 1704067210]],
            'nextToken' => null,
        ])]);

        $this->getJson(route('codi-qr.status', $qr))
            ->assertOk()
            ->assertJson(['status' => 'PAID', 'label' => 'Pagado', 'open' => false, 'paid' => true, 'error' => null])
            ->assertSessionHas('status', '¡Pago recibido! Pey confirmó el pago.');

        $this->assertSame(CodiQrStatus::Paid, $qr->fresh()->status);
    }

    public function test_status_endpoint_keeps_waiting_while_unpaid(): void
    {
        $qr = CodiQr::create([
            'amount' => 10, 'expiration' => 600, 'num_ref' => '0', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'WAIT1', 'qr_string' => 'q', 'expires_at' => now()->addMinutes(5),
        ]);

        Http::fake(['api.pey.mx/transaction/codi/qr/WAIT1*' => Http::response(['items' => [], 'nextToken' => null])]);

        $this->getJson(route('codi-qr.status', $qr))
            ->assertOk()
            ->assertJson(['status' => 'CREATED', 'open' => true, 'paid' => false])
            ->assertSessionMissing('status');
    }

    public function test_status_endpoint_does_not_hit_pey_again_within_min_interval(): void
    {
        $qr = CodiQr::create([
            'amount' => 10, 'expiration' => 600, 'num_ref' => '0', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'DEB1', 'qr_string' => 'q', 'expires_at' => now()->addMinutes(5),
            'synced_at' => now(),
        ]);

        Http::fake();

        $this->getJson(route('codi-qr.status', $qr))->assertOk()->assertJson(['status' => 'CREATED', 'open' => true]);

        Http::assertNothingSent();
    }

    public function test_status_endpoint_does_not_call_pey_for_closed_qr(): void
    {
        $qr = CodiQr::create([
            'amount' => 10, 'expiration' => 600, 'num_ref' => '0', 'status' => CodiQrStatus::Paid,
            'codi_qr_id' => 'DONE1', 'qr_string' => 'q',
        ]);

        Http::fake();

        $this->getJson(route('codi-qr.status', $qr))->assertOk()->assertJson(['status' => 'PAID', 'open' => false]);

        Http::assertNothingSent();
    }

    public function test_status_endpoint_reports_pey_errors_without_failing(): void
    {
        $qr = CodiQr::create([
            'amount' => 10, 'expiration' => 600, 'num_ref' => '0', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'ERR1', 'qr_string' => 'q', 'expires_at' => now()->addMinutes(5),
        ]);

        Http::fake(['api.pey.mx/transaction/codi/qr/ERR1*' => Http::response($this->peyError('CALL_LIMIT_REACHED'), 429)]);

        $this->getJson(route('codi-qr.status', $qr))
            ->assertOk()
            ->assertJson(['status' => 'CREATED', 'open' => true, 'error' => ['rate_limited' => true]]);
    }

    public function test_sync_waits_grace_period_before_expiring(): void
    {
        $qr = CodiQr::create([
            'amount' => 100, 'expiration' => 360, 'num_ref' => '0', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'GRACE1', 'qr_string' => 'q', 'expires_at' => now()->subSeconds(10),
        ]);

        Http::fake(['api.pey.mx/transaction/codi/qr/GRACE1*' => Http::response(['items' => [], 'nextToken' => null])]);

        $this->post(route('codi-qr.refresh', $qr));

        // Vencido hace 10 s: dentro del margen de gracia, un pago tardío aún puede aparecer.
        $this->assertSame(CodiQrStatus::Created, $qr->fresh()->status);
    }

    public function test_show_page_includes_watcher_only_while_open(): void
    {
        $open = CodiQr::create([
            'amount' => 10, 'expiration' => 600, 'num_ref' => '0', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'W1', 'qr_string' => 'q', 'expires_at' => now()->addMinutes(5),
        ]);
        $paid = CodiQr::create([
            'amount' => 10, 'expiration' => 600, 'num_ref' => '0', 'status' => CodiQrStatus::Paid,
            'codi_qr_id' => 'W2', 'qr_string' => 'q',
        ]);

        $this->get(route('codi-qr.show', $open))->assertOk()
            ->assertSee('data-payment-watch', false)
            ->assertSee(route('codi-qr.status', $open), false);
        $this->get(route('codi-qr.show', $paid))->assertOk()->assertDontSee('data-payment-watch', false);
    }

    public function test_pages_render(): void
    {
        $qr = CodiQr::create([
            'amount' => 99.9, 'expiration' => 600, 'num_ref' => '1', 'status' => CodiQrStatus::Created,
            'codi_qr_id' => 'IDC1', 'qr_string' => '{"IDC":"IDC1"}', 'expires_at' => now()->addMinutes(10),
            'metadata' => ['orderId' => '1'],
        ]);

        $this->get(route('codi-qr.create'))->assertOk()->assertSee('Generar QR');
        $this->get(route('codi-qr.index'))->assertOk()->assertSee('IDC1');
        $this->get(route('codi-qr.show', $qr))->assertOk()
            ->assertSee('data-qr-value', false)
            ->assertSee('Copiar qrString')
            ->assertSee('orderId');
    }
}
