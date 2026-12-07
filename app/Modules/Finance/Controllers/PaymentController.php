<?php

namespace App\Modules\Finance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Actions\VerifyPaymentAction;
use App\Modules\Finance\Models\Payment;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function verify(Request $request, Payment $payment, VerifyPaymentAction $action): RedirectResponse
    {
        $this->authorize('verify', $payment);

        try {
            $action->verify($payment, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', "Pembayaran {$payment->payment_number} berhasil diverifikasi.");
    }

    public function reject(Request $request, Payment $payment, VerifyPaymentAction $action): RedirectResponse
    {
        $this->authorize('verify', $payment);

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $action->reject($payment, $request->user(), $data['rejection_reason']);
        } catch (DomainException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', "Pembayaran {$payment->payment_number} ditolak.");
    }
}
