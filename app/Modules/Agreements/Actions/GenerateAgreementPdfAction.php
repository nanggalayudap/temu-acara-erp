<?php

namespace App\Modules\Agreements\Actions;

use App\Modules\Agreements\Models\Agreement;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;

class GenerateAgreementPdfAction
{
    public function execute(Agreement $agreement): DomPdfInstance
    {
        $agreement->load([
            'order',
            'customer',
            'quotation.items',
            'acceptedByUser',
            'amendments' => fn ($query) => $query->where('status', 'approved'),
        ]);

        return Pdf::loadView('pdf.agreement', [
            'agreement' => $agreement,
        ])->setPaper('a4', 'portrait');
    }
}
