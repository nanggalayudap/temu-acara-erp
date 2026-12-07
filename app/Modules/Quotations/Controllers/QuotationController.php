<?php

namespace App\Modules\Quotations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ServiceItem;
use App\Modules\Orders\Models\Order;
use App\Modules\Quotations\Actions\AddQuotationCommentAction;
use App\Modules\Quotations\Actions\ApproveQuotationAction;
use App\Modules\Quotations\Actions\CreateQuotationAction;
use App\Modules\Quotations\Actions\RespondQuotationAction;
use App\Modules\Quotations\Actions\SendQuotationAction;
use App\Modules\Quotations\Models\Quotation;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Quotation::class);

        $user = $request->user();

        $quotations = Quotation::query()
            ->with(['order.customer', 'creator'])
            ->when($user->isCustomer(), function ($query) use ($user) {
                $query->where('status', '!=', QuotationStatus::Draft->value)
                    ->whereHas('order', fn ($q) => $q->where('customer_id', $user->id));
            })
            ->latest()
            ->paginate(15);

        return view('quotations.index', [
            'quotations' => $quotations,
        ]);
    }

    public function create(Order $order): View
    {
        $this->authorize('create', Quotation::class);

        $order->load('package.packageItems.serviceItem');
        $serviceItems = ServiceItem::query()->where('is_active', true)->orderBy('name')->get();

        return view('quotations.create', [
            'order' => $order,
            'serviceItems' => $serviceItems,
        ]);
    }

    public function store(Request $request, Order $order, CreateQuotationAction $action): RedirectResponse
    {
        $this->authorize('create', Quotation::class);

        $data = $request->validate([
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'valid_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_item_id' => ['nullable', 'uuid', 'exists:service_items,id'],
            'items.*.item_name' => ['required', 'string', 'max:160'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.cost_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $quotation = $action->execute($order, $request->user(), $data, $data['items']);
        } catch (DomainException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()])->withInput();
        }

        return redirect()->route('quotations.show', $quotation)
            ->with('success', "Quotation {$quotation->quotation_number} versi {$quotation->version} berhasil dibuat.");
    }

    public function show(Request $request, Quotation $quotation): View
    {
        $this->authorize('view', $quotation);

        $quotation->load([
            'order.customer',
            'items',
            'creator',
            'approver',
            'agreement',
            'comments' => function ($q) use ($request) {
                if ($request->user()->isCustomer()) {
                    $q->where('is_internal', false);
                }
                $q->with('user');
            },
        ]);

        return view('quotations.show', [
            'quotation' => $quotation,
        ]);
    }

    public function send(Request $request, Quotation $quotation, SendQuotationAction $action): RedirectResponse
    {
        $this->authorize('send', $quotation);

        try {
            $action->execute($quotation, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()]);
        }

        return back()->with('success', 'Quotation berhasil dikirim ke pelanggan.');
    }

    public function approve(Request $request, Quotation $quotation, ApproveQuotationAction $action): RedirectResponse
    {
        $this->authorize('approve', $quotation);

        try {
            $action->execute($quotation, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()]);
        }

        return back()->with('success', 'Quotation telah disetujui oleh Operations Manager.');
    }

    public function respond(Request $request, Quotation $quotation, RespondQuotationAction $action): RedirectResponse
    {
        $this->authorize('respond', $quotation);

        $data = $request->validate([
            'decision' => ['required', 'in:accept,request_revision,reject'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            if ($data['decision'] === 'accept') {
                $agreement = $action->accept($quotation, $request->user());

                return redirect()->route('agreements.show', $agreement)
                    ->with('success', "Quotation disetujui! Perjanjian {$agreement->agreement_number} dan Proyek telah dibuat.");
            }

            if ($data['decision'] === 'request_revision') {
                $request->validate(['reason' => ['required', 'string', 'max:1000']]);
                $action->requestRevision($quotation, $request->user(), $data['reason']);

                return back()->with('success', 'Permintaan revisi telah dikirim ke tim Sales.');
            }

            $action->reject($quotation, $request->user(), $data['reason'] ?? null);

            return back()->with('success', 'Quotation telah ditolak.');
        } catch (DomainException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()]);
        }
    }

    public function addComment(Request $request, Quotation $quotation, AddQuotationCommentAction $action): RedirectResponse
    {
        $this->authorize('comment', $quotation);

        $data = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        $action->execute($quotation, $request->user(), $data['comment'], $request->boolean('is_internal'));

        return back()->with('success', 'Komentar ditambahkan.');
    }
}
