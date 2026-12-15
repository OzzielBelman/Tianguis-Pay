<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentLinkRequest;
use App\Http\Requests\UpdatePaymentLinkAmountRequest;
use App\Models\PaymentLink;
use App\Services\Pey\Exceptions\PeyApiException;
use App\Services\Pey\PaymentLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentLinkController extends Controller
{
    public function __construct(private readonly PaymentLinkService $service) {}

    public function index(): View
    {
        return view('payment-links.index', ['links' => PaymentLink::latest()->paginate(20)]);
    }

    public function create(): View
    {
        return view('payment-links.create');
    }

    public function store(StorePaymentLinkRequest $request): RedirectResponse
    {
        try {
            $link = $this->service->create($request->toServiceData(), $request->user()?->id);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e, withInput: true);
        }

        return redirect()->route('payment-links.show', $link)->with('status', 'Liga de pago creada.');
    }

    public function show(PaymentLink $paymentLink): View
    {
        return view('payment-links.show', ['link' => $paymentLink->load('transactions')]);
    }

    public function refresh(PaymentLink $paymentLink): RedirectResponse
    {
        try {
            $this->service->refresh($paymentLink);
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e);
        }

        return back()->with('status', 'Estatus actualizado: '.$paymentLink->status->label());
    }

    public function updateAmount(UpdatePaymentLinkAmountRequest $request, PaymentLink $paymentLink): RedirectResponse
    {
        if (! $paymentLink->status->canUpdateAmount()) {
            return back()->withErrors(['amount' => 'Solo se puede cambiar el monto de una liga pendiente.']);
        }

        try {
            $this->service->updateAmount($paymentLink, $request->validated('amount'));
        } catch (PeyApiException $e) {
            return $this->backWithPeyError($e, withInput: true);
        }

        return back()->with('status', 'Monto actualizado a $'.number_format((float) $paymentLink->amount, 2).' MXN.');
    }
}
