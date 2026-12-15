<?php

use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\CodiPushNotificationController;
use App\Http\Controllers\CodiQrController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentLinkController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

/*
| IMPORTANTE: estas rutas operan cobros reales con la API Key de Pey.
| Antes de exponer la app fuera de tu equipo, envuélvelas en ->middleware('auth')
| (p. ej. instalando Laravel Breeze) — ver README.
*/

Route::get('/', HomeController::class)->name('home');

// QR CoDi — POST /codi/qr, GET /transaction/codi/qr/{id}
Route::prefix('codi-qr')->name('codi-qr.')->controller(CodiQrController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:pey-write')->name('store');
    Route::get('/{codiQr}', 'show')->name('show');
    Route::get('/{codiQr}/status', 'status')->middleware('throttle:pey-status')->name('status');
    Route::post('/{codiQr}/refresh', 'refresh')->middleware('throttle:pey-read')->name('refresh');
});

// Push CoDi — POST /codi/pn, GET /transaction/{id}
Route::prefix('codi-push')->name('codi-push.')->controller(CodiPushNotificationController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:pey-write')->name('store');
    Route::get('/{push}', 'show')->name('show');
    Route::get('/{push}/status', 'status')->middleware('throttle:pey-status')->name('status');
    Route::post('/{push}/refresh', 'refresh')->middleware('throttle:pey-read')->name('refresh');
});

// Cuentas bancarias — POST /bank-account, GET /bank-account/{id}, GET /transaction/bank-account/{id}
Route::prefix('bank-accounts')->name('bank-accounts.')->controller(BankAccountController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:pey-write')->name('store');
    Route::post('/import', 'import')->middleware('throttle:pey-read')->name('import');
    Route::get('/{bankAccount}', 'show')->name('show');
    Route::post('/{bankAccount}/refresh', 'refresh')->middleware('throttle:pey-read')->name('refresh');
    Route::post('/{bankAccount}/transactions', 'syncTransactions')->middleware('throttle:pey-read')->name('transactions');
});

// Ligas de pago — POST /payment-link/create, POST /payment-link/update, GET /payment-link/{id}
Route::prefix('payment-links')->name('payment-links.')->controller(PaymentLinkController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:pey-write')->name('store');
    Route::get('/{paymentLink}', 'show')->name('show');
    Route::post('/{paymentLink}/refresh', 'refresh')->middleware('throttle:pey-read')->name('refresh');
    Route::patch('/{paymentLink}/amount', 'updateAmount')->middleware('throttle:pey-write')->name('amount');
});

// Transacciones — GET /transaction/{id}, GET /transaction/api-key
Route::prefix('transactions')->name('transactions.')->controller(TransactionController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/sync', 'sync')->middleware('throttle:pey-read')->name('sync');
    Route::get('/{transaction}', 'show')->name('show');
    Route::post('/{transaction}/refresh', 'refresh')->middleware('throttle:pey-read')->name('refresh');
});
