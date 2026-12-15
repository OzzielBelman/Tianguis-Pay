<?php

namespace Tests\Feature\Pey;

use App\Enums\CodiPushStatus;
use App\Models\CodiPushNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CodiPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_push_and_persists_response(): void
    {
        Http::fake(['api.pey.mx/codi/pn' => Http::response([
            'transactionId' => '01HXYZTXN1234567890ABCDE00',
            'codiId' => '12345678901234567890',
        ])]);

        $this->post(route('codi-push.store'), [
            'amount' => '250',
            'phone_number' => '55 1234-5678',
            'concept' => 'Servicio',
        ])->assertSessionHasNoErrors();

        $push = CodiPushNotification::sole();
        $this->assertSame(CodiPushStatus::Sent, $push->status);
        $this->assertSame('5512345678', $push->phone_number);
        $this->assertSame('01HXYZTXN1234567890ABCDE00', $push->transaction_id);
        $this->assertSame('12345678901234567890', $push->codi_id);
        $this->assertTrue($push->expires_at->isFuture());

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.pey.mx/codi/pn'
            && $r['phoneNumber'] === '5512345678'
            && $r['amount'] === 250.0
            && $r['expiration'] === 360);
    }

    public function test_validates_push_rules(): void
    {
        $this->post(route('codi-push.store'), [
            'amount' => 0,
            'phone_number' => '12345',
            'expiration' => 300,
        ])->assertSessionHasErrors(['amount', 'phone_number', 'expiration']);

        $this->post(route('codi-push.store'), ['amount' => 1_000_001, 'phone_number' => '5512345678'])
            ->assertSessionHasErrors(['amount']);

        Http::assertNothingSent();
    }

    public function test_sync_marks_paid(): void
    {
        $push = CodiPushNotification::create([
            'amount' => 250, 'phone_number' => '5512345678', 'expiration' => 360, 'num_ref' => '0',
            'status' => CodiPushStatus::Sent, 'transaction_id' => 'TXN1', 'expires_at' => now()->addMinutes(5),
        ]);

        Http::fake(['api.pey.mx/transaction/TXN1' => Http::response([
            'id' => 'TXN1', 'status' => 'PAID', 'amount' => 250, 'paymentMethod' => 'CODI',
            'payableType' => 'API_CODI_PN', 'dateCreated' => 1704067200, 'datePaid' => 1704067260,
        ])]);

        $this->post(route('codi-push.refresh', $push))->assertSessionHas('status');

        $push->refresh();
        $this->assertSame(CodiPushStatus::Paid, $push->status);
        $this->assertCount(1, $push->transactions);
    }

    public function test_not_found_after_expiration_closes_push(): void
    {
        $push = CodiPushNotification::create([
            'amount' => 250, 'phone_number' => '5512345678', 'expiration' => 360, 'num_ref' => '0',
            'status' => CodiPushStatus::Sent, 'transaction_id' => 'TXN2', 'expires_at' => now()->subMinute(),
        ]);

        Http::fake(['api.pey.mx/transaction/TXN2' => Http::response($this->peyError('NOT_FOUND'), 404)]);

        $this->post(route('codi-push.refresh', $push))->assertSessionHas('status');

        $this->assertSame(CodiPushStatus::Expired, $push->fresh()->status);
    }

    public function test_status_endpoint_detects_payment_automatically(): void
    {
        $push = CodiPushNotification::create([
            'amount' => 250, 'phone_number' => '5512345678', 'expiration' => 360, 'num_ref' => '0',
            'status' => CodiPushStatus::Sent, 'transaction_id' => 'TXN9', 'expires_at' => now()->addMinutes(5),
        ]);

        Http::fake(['api.pey.mx/transaction/TXN9' => Http::response([
            'id' => 'TXN9', 'status' => 'PAID', 'amount' => 250, 'paymentMethod' => 'CODI',
            'payableType' => 'API_CODI_PN', 'dateCreated' => 1704067200, 'datePaid' => 1704067260,
        ])]);

        $this->getJson(route('codi-push.status', $push))
            ->assertOk()
            ->assertJson(['status' => 'PAID', 'open' => false, 'paid' => true])
            ->assertSessionHas('status');

        $this->assertSame(CodiPushStatus::Paid, $push->fresh()->status);
        $this->get(route('codi-push.show', $push))->assertOk()->assertDontSee('data-payment-watch', false);
    }

    public function test_pages_render(): void
    {
        $push = CodiPushNotification::create([
            'amount' => 250, 'phone_number' => '5512345678', 'expiration' => 360, 'num_ref' => '0',
            'status' => CodiPushStatus::Sent, 'transaction_id' => 'TXN3', 'expires_at' => now()->addMinutes(5),
        ]);

        $this->get(route('codi-push.create'))->assertOk();
        $this->get(route('codi-push.index'))->assertOk()->assertSee('5678')->assertDontSee('5512345678');
        $this->get(route('codi-push.show', $push))->assertOk()->assertSee('Consultar pago');
    }
}
