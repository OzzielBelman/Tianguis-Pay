<?php

namespace Tests\Feature\Pey;

use App\Enums\PaymentLinkStatus;
use App\Models\PaymentLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentLinkTest extends TestCase
{
    use RefreshDatabase;

    private const PEY_ID = '01HXYZLINK1234567890ABCDEF';

    private function pendingLink(): PaymentLink
    {
        return PaymentLink::create([
            'pey_id' => self::PEY_ID, 'url' => 'https://pay.pey.mx/l/abc', 'amount' => 500,
            'success_url' => 'https://example.com/ok', 'back_url' => 'https://example.com/back',
            'status' => PaymentLinkStatus::Pending,
        ]);
    }

    public function test_requires_https_urls_and_positive_amount(): void
    {
        $this->post(route('payment-links.store'), [
            'amount' => 0,
            'success_url' => 'http://example.com/ok',
            'back_url' => 'no-es-url',
        ])->assertSessionHasErrors(['amount', 'success_url', 'back_url']);

        Http::assertNothingSent();
    }

    public function test_creates_payment_link(): void
    {
        Http::fake(['api.pey.mx/payment-link/create' => Http::response(['id' => self::PEY_ID, 'url' => 'https://pay.pey.mx/l/abc'])]);

        $this->post(route('payment-links.store'), [
            'amount' => '500',
            'success_url' => 'https://example.com/ok',
            'back_url' => 'https://example.com/back',
            'has_tip' => '1',
            'client_reference_id' => 'Pedido-1',
        ])->assertSessionHasNoErrors();

        $link = PaymentLink::sole();
        $this->assertSame(PaymentLinkStatus::Pending, $link->status);
        $this->assertSame('https://pay.pey.mx/l/abc', $link->url);

        Http::assertSent(fn (Request $r) => $r['successUrl'] === 'https://example.com/ok'
            && $r['hasTip'] === true
            && $r['isMultiplePayments'] === false
            && $r['clientReferenceId'] === 'Pedido-1');

        $this->get(route('payment-links.show', $link))->assertOk()->assertSee('Copiar liga')->assertSee('Cambiar monto');
    }

    public function test_refresh_updates_status_and_stores_transactions(): void
    {
        $link = $this->pendingLink();

        Http::fake(['api.pey.mx/payment-link/'.self::PEY_ID => Http::response([
            'id' => self::PEY_ID, 'amount' => 500, 'status' => 'PARTIAL', 'remainingAmount' => 200,
            'transactionCount' => 1, 'isMultiplePayments' => true, 'paymentMethods' => ['CODI', 'CARD'],
            'transactions' => [[
                'transactionId' => 'TXL1', 'paymentMethod' => 'CARD', 'datePaid' => 1704067200, 'amount' => 300,
                'amountBreakdown' => ['base' => 300],
            ]],
        ])]);

        $this->post(route('payment-links.refresh', $link));

        $link->refresh();
        $this->assertSame(PaymentLinkStatus::Partial, $link->status);
        $this->assertSame('200.00', $link->remaining_amount);
        $this->assertSame(['CODI', 'CARD'], $link->payment_methods);
        $this->assertSame('TXL1', $link->transactions->sole()->pey_id);
        $this->assertSame('PAYMENT_LINK', $link->transactions->sole()->payable_type);
    }

    public function test_updates_amount(): void
    {
        $link = $this->pendingLink();

        Http::fake(['api.pey.mx/payment-link/update' => Http::response(['id' => self::PEY_ID, 'amount' => 650.5])]);

        $this->patch(route('payment-links.amount', $link), ['amount' => '650.50'])->assertSessionHas('status');

        $this->assertSame('650.50', $link->fresh()->amount);
        Http::assertSent(fn (Request $r) => $r['paymentLinkId'] === self::PEY_ID && $r['amount'] === 650.5);
    }

    public function test_update_conflict_refreshes_status(): void
    {
        $link = $this->pendingLink();

        Http::fake([
            'api.pey.mx/payment-link/update' => Http::response($this->peyError('PAYMENT_LINK_NOT_PENDING'), 409),
            'api.pey.mx/payment-link/'.self::PEY_ID => Http::response(['id' => self::PEY_ID, 'amount' => 500, 'status' => 'PAID']),
        ]);

        $this->patch(route('payment-links.amount', $link), ['amount' => 600])
            ->assertSessionHas('pey_error.type', 'PAYMENT_LINK_NOT_PENDING');

        $this->assertSame(PaymentLinkStatus::Paid, $link->fresh()->status);
        $this->assertSame('500.00', $link->fresh()->amount);
    }

    public function test_amount_cannot_change_when_not_pending(): void
    {
        $link = $this->pendingLink();
        $link->update(['status' => PaymentLinkStatus::Paid]);

        $this->patch(route('payment-links.amount', $link), ['amount' => 600])->assertSessionHasErrors('amount');

        Http::assertNothingSent();
    }
}
