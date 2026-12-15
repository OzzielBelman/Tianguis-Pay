<?php

namespace App\Http\Controllers;

use App\Enums\PayableType;
use App\Enums\TransactionStatus;
use App\Models\PeyTransaction;
use App\Services\Pey\Exceptions\PeyApiException;
use App\Services\Pey\TransactionSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionSyncService $service) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(TransactionStatus::class)],
            'payable_type' => ['nullable', Rule::enum(PayableType::class)],
        ]);

        $transactions = PeyTransaction::with('transactionable')
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['payable_type'] ?? null, fn ($q, $v) => $q->where('payable_type', $v))
            ->latest('date_created')
            ->paginate(30)
            ->withQueryString();

        return view('transactions.index', compact('transactions', 'filters'));
    }

    public function show(PeyTransaction $transaction): View
    {
        return view('transactions.show', ['tx' => $transaction->load('transactionable', 'bankAccount')]);
    }

    /** GET /transaction/{id} */
    public function refresh(PeyTransaction $transaction): RedirectResponse
    {
        try {
            $this->service->fetch($transaction->pey_id);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e);
        }

        return back()->with('status', 'Transacción actualizada.');
    }

    /** GET /transaction/api-key (primera página = 80 más recientes) */
    public function sync(): RedirectResponse
    {
        try {
            $count = $this->service->syncApiKey(maxPages: 1);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e);
        }

        return back()->with('status', "Se sincronizaron {$count} transacciones de la API Key.");
    }
}
