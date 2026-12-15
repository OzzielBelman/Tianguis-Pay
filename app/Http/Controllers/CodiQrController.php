<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCodiQrRequest;
use App\Models\BankAccount;
use App\Models\CodiQr;
use App\Services\Pey\CodiQrService;
use App\Services\Pey\Exceptions\PeyApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CodiQrController extends Controller
{
    public function __construct(private readonly CodiQrService $service) {}

    public function index(): View
    {
        return view('codi-qr.index', ['qrs' => CodiQr::latest()->paginate(20)]);
    }

    public function create(): View
    {
        return view('codi-qr.create', [
            'bankAccounts' => BankAccount::active()->orderBy('alias')->get(),
        ]);
    }

    public function store(StoreCodiQrRequest $request): RedirectResponse
    {
        try {
            $qr = $this->service->create($request->toServiceData(), $request->user()?->id);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e, withInput: true);
        }

        return redirect()->route('codi-qr.show', $qr)->with('status', 'QR generado correctamente.');
    }

    public function show(CodiQr $codiQr): View
    {
        return view('codi-qr.show', ['qr' => $codiQr->load('transactions', 'bankAccount')]);
    }

    /** GET /codi-qr/{id}/status — verificación automática del pago desde la página del QR. */
    public function status(CodiQr $codiQr): JsonResponse
    {
        return $this->paymentStatusResponse($codiQr, fn (CodiQr $qr) => $this->service->syncStatus($qr));
    }

    public function refresh(CodiQr $codiQr): RedirectResponse
    {
        try {
            $this->service->syncStatus($codiQr);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e);
        }

        return back()->with('status', 'Estatus actualizado: '.$codiQr->status->label());
    }
}
