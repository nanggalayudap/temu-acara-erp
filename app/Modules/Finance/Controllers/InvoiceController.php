<?php

namespace App\Modules\Finance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Finance\Actions\CreateInvoiceAction;
use App\Modules\Finance\Actions\GenerateInvoicePdfAction;
use App\Modules\Finance\Actions\GenerateInvoiceQrAction;
use App\Modules\Finance\Actions\IssueInvoiceAction;
use App\Modules\Finance\Actions\RecordPaymentAction;
use App\Modules\Finance\Actions\VoidInvoiceAction;
use App\Modules\Finance\Models\Invoice;
use App\Shared\Enums\InvoiceType;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $user = $request->user();

        $invoices = Invoice::query()
            ->with(['agreement.order', 'customer'])
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->latest()
            ->paginate(15);

        $agreements = Agreement::query()->with('order')->latest()->get();

        return view('finance.invoices.index', [
            'invoices' => $invoices,
            'agreements' => $agreements,
            'invoiceTypes' => InvoiceType::cases(),
        ]);
    }

    public function store(Request $request, CreateInvoiceAction $action): RedirectResponse
    {
        $this->authorize('manage', Invoice::class);

        $data = $request->validate([
            'agreement_id' => ['required', 'uuid', 'exists:agreements,id'],
            'type' => ['required', Rule::in(array_column(InvoiceType::cases(), 'value'))],
            'subtotal' => ['required', 'numeric', 'min:1'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'issue_immediately' => ['nullable', 'boolean'],
        ]);

        $agreement = Agreement::query()->findOrFail($data['agreement_id']);
        $invoice = $action->execute($agreement, $request->user(), [
            'type' => $data['type'],
            'subtotal' => $data['subtotal'],
            'tax_amount' => $data['tax_amount'] ?? 0,
            'due_date' => $data['due_date'],
            'notes' => $data['notes'] ?? null,
            'issue_immediately' => $request->boolean('issue_immediately'),
        ]);

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_number} berhasil dibuat.");
    }

    public function show(Invoice $invoice, GenerateInvoiceQrAction $generateQr): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['agreement.order', 'customer', 'issuer', 'voider', 'payments.recorder', 'payments.verifier']);

        return view('finance.invoices.show', [
            'invoice' => $invoice,
            'qrDataUri' => $generateQr->execute($invoice),
            'verificationUrl' => $generateQr->verificationUrl($invoice),
        ]);
    }

    public function downloadPdf(Invoice $invoice, GenerateInvoicePdfAction $action): Response
    {
        $this->authorize('view', $invoice);

        return $action->execute($invoice)->download("{$invoice->invoice_number}.pdf");
    }

    public function verify(Request $request, Invoice $invoice): View
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Tautan verifikasi invoice tidak valid.');
        }

        $invoice->load(['agreement', 'customer']);

        return view('finance.invoices.verify', [
            'invoice' => $invoice,
        ]);
    }

    public function issue(Request $request, Invoice $invoice, IssueInvoiceAction $action): RedirectResponse
    {
        $this->authorize('manage', Invoice::class);

        try {
            $action->execute($invoice, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('success', 'Invoice berhasil diterbitkan.');
    }

    public function void(Request $request, Invoice $invoice, VoidInvoiceAction $action): RedirectResponse
    {
        $this->authorize('manage', Invoice::class);

        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $action->execute($invoice, $request->user(), $data['void_reason']);
        } catch (DomainException $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('success', 'Invoice berhasil di-void.');
    }

    public function recordPayment(Request $request, Invoice $invoice, RecordPaymentAction $action): RedirectResponse
    {
        $this->authorize('recordPayment', $invoice);

        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'max:60'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $action->execute($invoice, $request->user(), $data);
        } catch (DomainException $e) {
            return back()->withErrors(['payment' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Pembayaran dicatat dan menunggu verifikasi Finance.');
    }
}
