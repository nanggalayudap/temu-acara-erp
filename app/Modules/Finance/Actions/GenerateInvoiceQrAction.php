<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\Invoice;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\URL;

class GenerateInvoiceQrAction
{
    public function verificationUrl(Invoice $invoice): string
    {
        return URL::signedRoute('invoices.verify', ['invoice' => $invoice->id]);
    }

    public function execute(Invoice $invoice): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'scale' => 4,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($this->verificationUrl($invoice));
    }
}
