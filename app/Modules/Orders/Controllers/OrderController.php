<?php

namespace App\Modules\Orders\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Notifications\Actions\UploadAttachmentAction;
use App\Modules\Orders\Actions\CreateOrderAction;
use App\Modules\Orders\Actions\TransitionOrderStatusAction;
use App\Modules\Orders\Models\Order;
use App\Shared\Enums\OrderStatus;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $orders = Order::query()
            ->with(['customer', 'package'])
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('order_number', 'like', "%{$search}%")
                        ->orWhere('event_name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'search' => $search,
            'selectedStatus' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Order::class);

        $packages = ServicePackage::query()->where('is_available', true)->orderBy('name')->get();

        return view('orders.create', [
            'packages' => $packages,
            'selectedPackageId' => $request->query('package_id'),
        ]);
    }

    public function store(Request $request, CreateOrderAction $action): RedirectResponse
    {
        $this->authorize('create', Order::class);

        $data = $request->validate([
            'package_id' => ['nullable', 'uuid', 'exists:service_packages,id'],
            'event_name' => ['required', 'string', 'max:180'],
            'event_type' => ['required', 'string', 'max:100'],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'event_end_date' => ['nullable', 'date', 'after_or_equal:event_date'],
            'location' => ['required', 'string', 'max:255'],
            'estimated_guests' => ['required', 'integer', 'min:1'],
            'budget_estimate' => ['nullable', 'numeric', 'min:0'],
            'requirements' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $order = $action->execute($request->user(), $data);

        return redirect()->route('orders.show', $order)->with('success', "Order {$order->order_number} berhasil dibuat.");
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load([
            'customer',
            'package.packageItems.serviceItem',
            'reviewer',
            'statusHistories.changedByUser',
            'quotations.items',
            'agreement',
            'attachments',
        ]);

        return view('orders.show', [
            'order' => $order,
            'allowedTransitions' => $order->status->allowedTransitions(),
        ]);
    }

    public function transitionStatus(Request $request, Order $order, TransitionOrderStatusAction $action): RedirectResponse
    {
        $data = $request->validate([
            'target_status' => ['required', Rule::in(array_column(OrderStatus::cases(), 'value'))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetStatus = OrderStatus::from($data['target_status']);

        if ($targetStatus === OrderStatus::Cancelled) {
            $this->authorize('cancel', $order);
        } else {
            $this->authorize('review', $order);
        }

        try {
            $action->execute($order, $targetStatus, $request->user(), $data['notes'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', "Status order diperbarui menjadi {$targetStatus->label()}.");
    }

    public function uploadAttachment(Request $request, Order $order, UploadAttachmentAction $action): RedirectResponse
    {
        $this->authorize('view', $order);

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        try {
            $action->execute($order, $request->file('file'), $request->user(), 'orders');
        } catch (DomainException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Lampiran berhasil diunggah.');
    }
}
