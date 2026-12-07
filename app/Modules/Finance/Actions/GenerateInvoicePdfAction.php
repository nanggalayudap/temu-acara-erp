<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;

class GenerateInvoicePdfAction
{
    public function __construct(
        private readonly GenerateInvoiceQrAction $generateQr,
    ) {}

    public function execute(Invoice $invoice): DomPdfInstance
    {
        $invoice->load(['agreement.order', 'customer', 'issuer', 'voider']);

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'qrDataUri' => $this->generateQr->execute($invoice),
            'verificationUrl' => $this->generateQr->verificationUrl($invoice),
        ])->setPaper('a4', 'portrait');
    }
}
