<?php

namespace App\Http\Controllers;

use App\Enums\BankAccountEntity;
use App\Http\Requests\ImportBankAccountRequest;
use App\Http\Requests\StoreBankAccountRequest;
use App\Models\BankAccount;
use App\Services\Pey\BankAccountService;
use App\Services\Pey\Exceptions\PeyApiException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BankAccountController extends Controller
{
    public function __construct(private readonly BankAccountService $service) {}

    public function index(): View
    {
        return view('bank-accounts.index', ['accounts' => BankAccount::latest()->paginate(20)]);
    }

    public function create(): View
    {
        return view('bank-accounts.create', ['entities' => BankAccountEntity::cases()]);
    }

    public function store(StoreBankAccountRequest $request): RedirectResponse
    {
        try {
            $account = $this->service->register($request->toServiceData(), $request->user()?->id);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e, withInput: true);
        }

        return redirect()->route('bank-accounts.show', $account)
            ->with('status', 'Cuenta registrada. Banxico puede tardar hasta 5 días hábiles en activarla.');
    }

    public function import(ImportBankAccountRequest $request): RedirectResponse
    {
        try {
            $account = $this->service->import($request->validated('pey_id'), $request->user()?->id);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e, withInput: true);
        }

        return redirect()->route('bank-accounts.show', $account)->with('status', 'Cuenta importada desde Pey.');
    }

    public function show(BankAccount $bankAccount): View
    {
        return view('bank-accounts.show', [
            'account' => $bankAccount,
            'transactions' => $bankAccount->transactions()->with('transactionable')->limit(50)->get(),
        ]);
    }

    public function refresh(BankAccount $bankAccount): RedirectResponse
    {
        try {
            $this->service->refresh($bankAccount);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e);
        }

        return back()->with('status', 'Estatus CoDi: '.$bankAccount->status->label());
    }

    public function syncTransactions(BankAccount $bankAccount): RedirectResponse
    {
        try {
            $count = $this->service->syncTransactions($bankAccount);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e);
        }

        return back()->with('status', "Se sincronizaron {$count} transacciones pagadas.");
    }
}
