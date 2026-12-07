<?php

namespace App\Modules\Agreements\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Agreements\Actions\GenerateAgreementPdfAction;
use App\Modules\Agreements\Actions\ManageAmendmentAction;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Agreements\Models\AgreementAmendment;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AgreementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Agreement::class);

        $user = $request->user();

        $agreements = Agreement::query()
            ->with(['order', 'customer', 'project'])
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->latest()
            ->paginate(15);

        return view('agreements.index', [
            'agreements' => $agreements,
        ]);
    }

    public function show(Agreement $agreement): View
    {
        $this->authorize('view', $agreement);

        $agreement->load([
            'order',
            'customer',
            'quotation.items',
            'acceptedByUser',
            'amendments.requester',
            'amendments.approver',
            'project',
            'invoices',
        ]);

        return view('agreements.show', [
            'agreement' => $agreement,
        ]);
    }

    public function downloadPdf(Agreement $agreement, GenerateAgreementPdfAction $action): Response
    {
        $this->authorize('view', $agreement);

        $pdf = $action->execute($agreement);

        return $pdf->download("{$agreement->agreement_number}.pdf");
    }

    public function requestAmendment(Request $request, Agreement $agreement, ManageAmendmentAction $action): RedirectResponse
    {
        $this->authorize('requestAmendment', $agreement);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:2000'],
            'amount_delta' => ['required', 'numeric'],
        ]);

        try {
            $action->request($agreement, $request->user(), $data['title'], $data['description'], $data['amount_delta']);
        } catch (DomainException $e) {
            return back()->withErrors(['amendment' => $e->getMessage()]);
        }

        return back()->with('success', 'Pengajuan adendum berhasil dicatat.');
    }

    public function approveAmendment(Request $request, Agreement $agreement, AgreementAmendment $amendment, ManageAmendmentAction $action): RedirectResponse
    {
        $this->authorize('approveAmendment', $agreement);

        try {
            $action->approve($amendment, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['amendment' => $e->getMessage()]);
        }

        return back()->with('success', "Adendum {$amendment->amendment_number} telah disetujui.");
    }
}
