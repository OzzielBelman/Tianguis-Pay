<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCodiPushNotificationRequest;
use App\Models\BankAccount;
use App\Models\CodiPushNotification;
use App\Services\Pey\CodiPushService;
use App\Services\Pey\Exceptions\PeyApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CodiPushNotificationController extends Controller
{
    public function __construct(private readonly CodiPushService $service) {}

    public function index(): View
    {
        return view('codi-push.index', ['pushes' => CodiPushNotification::latest()->paginate(20)]);
    }

    public function create(): View
    {
        return view('codi-push.create', [
            'bankAccounts' => BankAccount::active()->orderBy('alias')->get(),
        ]);
    }

    public function store(StoreCodiPushNotificationRequest $request): RedirectResponse
    {
        try {
            $push = $this->service->create($request->toServiceData(), $request->user()?->id);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e, withInput: true);
        }

        return redirect()->route('codi-push.show', $push)
            ->with('status', 'Solicitud de cobro enviada al teléfono del pagador.');
    }

    public function show(CodiPushNotification $push): View
    {
        return view('codi-push.show', ['push' => $push->load('transactions', 'bankAccount')]);
    }

    /** GET /codi-push/{id}/status — verificación automática del pago desde la página del cobro. */
    public function status(CodiPushNotification $push): JsonResponse
    {
        return $this->paymentStatusResponse($push, fn (CodiPushNotification $p) => $this->service->syncStatus($p));
    }

    public function refresh(CodiPushNotification $push): RedirectResponse
    {
        try {
            $this->service->syncStatus($push);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e);
        }

        return back()->with('status', 'Estatus actualizado: '.$push->status->label());
    }
}
