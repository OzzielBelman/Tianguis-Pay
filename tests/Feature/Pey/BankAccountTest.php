<?php

namespace Tests\Feature\Pey;

use App\Enums\BankAccountStatus;
use App\Models\BankAccount;
use App\Rules\Clabe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BankAccountTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_CLABE = '032180000118359719';

    private const PEY_ID = '01HXYZBANK1234567890ABCDEF';

    public function test_clabe_check_digit(): void
    {
        $this->assertTrue(Clabe::hasValidCheckDigit(self::VALID_CLABE));
        $this->assertTrue(Clabe::hasValidCheckDigit('002010077777777771'));
        $this->assertFalse(Clabe::hasValidCheckDigit('032180000118359710'));
    }

    public function test_validates_registration(): void
    {
        $this->post(route('bank-accounts.store'), [
            'alias' => '',
            'name' => 'Empresa SA de CV',
            'clabe' => '032180000118359710',
            'entity' => 'OTRO',
        ])->assertSessionHasErrors(['alias', 'clabe', 'entity']);

        $this->post(route('bank-accounts.store'), [
            'alias' => 'Principal', 'name' => 'Juan Pérez', 'clabe' => self::VALID_CLABE,
            'entity' => 'PERSON', 'tax_id' => 'ABC123456XY1', // 12 = moral, no física
        ])->assertSessionHasErrors(['tax_id']);

        Http::assertNothingSent();
    }

    public function test_registers_account_as_pending(): void
    {
        Http::fake(['api.pey.mx/bank-account' => Http::response(['id' => self::PEY_ID, 'codiStatus' => 'PENDING'])]);

        $this->post(route('bank-accounts.store'), [
            'alias' => 'Principal',
            'name' => 'Empresa SA de CV',
            'clabe' => '0321 8000 0118 3597 19',
            'entity' => 'BUSINESS',
            'tax_id' => 'abc123456xy1',
        ])->assertSessionHasNoErrors();

        $account = BankAccount::sole();
        $this->assertSame(BankAccountStatus::Pending, $account->status);
        $this->assertSame(self::PEY_ID, $account->pey_id);

        Http::assertSent(fn (Request $r) => $r['clabe'] === self::VALID_CLABE
            && $r['entity'] === 'BUSINESS'
            && $r['taxId'] === 'ABC123456XY1');
    }

    public function test_invalid_clabe_from_pey_marks_failed(): void
    {
        Http::fake(['api.pey.mx/bank-account' => Http::response($this->peyError('INVALID_CLABE', 'Bank has no CoDi'), 400)]);

        $this->post(route('bank-accounts.store'), [
            'alias' => 'X', 'name' => 'Y', 'clabe' => self::VALID_CLABE, 'entity' => 'BUSINESS',
        ])->assertSessionHas('pey_error.type', 'INVALID_CLABE');

        $this->assertSame(BankAccountStatus::Failed, BankAccount::sole()->status);
    }

    public function test_refresh_updates_status_and_error_message(): void
    {
        $account = BankAccount::create([
            'pey_id' => self::PEY_ID, 'alias' => 'Principal', 'name' => 'Empresa', 'clabe' => self::VALID_CLABE,
            'entity' => 'BUSINESS', 'status' => BankAccountStatus::Pending,
        ]);

        Http::fake(['api.pey.mx/bank-account/'.self::PEY_ID => Http::response([
            'id' => self::PEY_ID, 'alias' => 'Principal', 'name' => 'Empresa', 'clabe' => self::VALID_CLABE,
            'entity' => 'BUSINESS', 'codiStatus' => 'ERROR', 'errorMessage' => 'Titular no coincide', 'dateCreated' => 1704067200,
        ])]);

        $this->post(route('bank-accounts.refresh', $account));

        $account->refresh();
        $this->assertSame(BankAccountStatus::Error, $account->status);
        $this->assertSame('Titular no coincide', $account->codi_error_message);
    }

    public function test_imports_existing_account(): void
    {
        Http::fake(['api.pey.mx/bank-account/'.self::PEY_ID => Http::response([
            'id' => self::PEY_ID, 'alias' => 'Externa', 'name' => 'Empresa', 'clabe' => self::VALID_CLABE,
            'entity' => 'BUSINESS', 'codiStatus' => 'ACTIVE',
        ])]);

        $this->post(route('bank-accounts.import'), ['pey_id' => strtolower(self::PEY_ID)])->assertSessionHasNoErrors();

        $account = BankAccount::sole();
        $this->assertSame(BankAccountStatus::Active, $account->status);
        $this->assertSame(1, BankAccount::active()->count());

        // La cuenta activa aparece como opción en el formulario de QR.
        $this->get(route('codi-qr.create'))->assertSee(self::PEY_ID);
    }

    public function test_syncs_bank_account_transactions(): void
    {
        $account = BankAccount::create([
            'pey_id' => self::PEY_ID, 'alias' => 'Principal', 'name' => 'Empresa', 'clabe' => self::VALID_CLABE,
            'entity' => 'BUSINESS', 'status' => BankAccountStatus::Active,
        ]);

        Http::fake(['api.pey.mx/transaction/bank-account/'.self::PEY_ID.'*' => Http::response([
            'items' => [['id' => 'TXB1', 'status' => 'PAID', 'amount' => 50, 'payableType' => 'API_CODI_QR', 'payableId' => 'IDC9']],
            'nextToken' => null,
        ])]);

        $this->post(route('bank-accounts.transactions', $account))->assertSessionHas('status');

        $this->assertSame(1, $account->transactions()->count());
        $this->get(route('bank-accounts.show', $account))->assertOk()->assertSee('QR CoDi');
    }
}
