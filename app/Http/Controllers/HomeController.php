<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\BankAccount;
use App\Models\CodiPushNotification;
use App\Models\CodiQr;
use App\Models\PaymentLink;
use App\Models\PeyTransaction;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'stats' => [
                'QR abiertos' => CodiQr::open()->count(),
                'Push pendientes' => CodiPushNotification::open()->count(),
                'Ligas abiertas' => PaymentLink::open()->count(),
                'Cuentas activas' => BankAccount::active()->count(),
            ],
            'paidToday' => PeyTransaction::where('status', TransactionStatus::Paid)
                ->where('date_paid', '>=', today())
                ->sum('amount'),
            'recentTransactions' => PeyTransaction::with('transactionable')->latest('date_created')->limit(8)->get(),
            'hasApiKey' => filled(config('services.pey.api_key')),
        ]);
    }
}
