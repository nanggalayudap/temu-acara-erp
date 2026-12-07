<?php

namespace App\Modules\Dashboard\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Orders\Models\Order;
use App\Modules\Projects\Models\Project;
use App\Modules\Quotations\Models\Quotation;
use App\Modules\Tasks\Models\Task;
use App\Shared\Enums\InvoiceStatus;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\PaymentStatus;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Enums\TaskStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isCustomer()) {
            $orders = Order::query()->where('customer_id', $user->id)->latest()->limit(5)->get();
            $invoices = Invoice::query()->where('customer_id', $user->id)->where('status', '!=', InvoiceStatus::Void->value)->latest()->limit(5)->get();
            $projects = Project::query()->whereHas('agreement', fn ($q) => $q->where('customer_id', $user->id))->latest()->limit(5)->get();

            return view('dashboard.index', [
                'mode' => 'customer',
                'stats' => [
                    'orders_total' => Order::query()->where('customer_id', $user->id)->count(),
                    'active_agreements' => Agreement::query()->where('customer_id', $user->id)->count(),
                    'unpaid_balance' => Invoice::query()->where('customer_id', $user->id)->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value, InvoiceStatus::Overdue->value])->sum('balance_due'),
                    'active_projects' => Project::query()->whereHas('agreement', fn ($q) => $q->where('customer_id', $user->id))->whereIn('status', [ProjectStatus::Planned->value, ProjectStatus::Ongoing->value])->count(),
                ],
                'recentOrders' => $orders,
                'recentInvoices' => $invoices,
                'recentProjects' => $projects,
            ]);
        }

        if ($user->isVendor()) {
            $vendorId = $user->vendorProfile?->id;
            $tasks = $vendorId
                ? Task::query()->with('project')->where('assigned_vendor_id', $vendorId)->latest()->limit(10)->get()
                : collect();

            return view('dashboard.index', [
                'mode' => 'vendor',
                'stats' => [
                    'assigned_tasks' => $vendorId ? Task::query()->where('assigned_vendor_id', $vendorId)->count() : 0,
                    'open_tasks' => $vendorId ? Task::query()->where('assigned_vendor_id', $vendorId)->whereIn('status', [TaskStatus::Todo->value, TaskStatus::InProgress->value])->count() : 0,
                    'completed_tasks' => $vendorId ? Task::query()->where('assigned_vendor_id', $vendorId)->where('status', TaskStatus::Completed->value)->count() : 0,
                ],
                'assignedTasks' => $tasks,
            ]);
        }

        // Internal staff / management / finance / sales
        return view('dashboard.index', [
            'mode' => 'internal',
            'stats' => [
                'open_orders' => Order::query()->whereIn('status', [OrderStatus::Submitted->value, OrderStatus::UnderReview->value, OrderStatus::WaitingCustomer->value])->count(),
                'pending_quotations' => Quotation::query()->where('requires_manager_approval', true)->whereNull('approved_by')->where('status', QuotationStatus::Draft->value)->count(),
                'ongoing_projects' => Project::query()->whereIn('status', [ProjectStatus::Planned->value, ProjectStatus::Ongoing->value])->count(),
                'outstanding_ar' => Invoice::query()->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value, InvoiceStatus::Overdue->value])->sum('balance_due'),
                'pending_payments' => Payment::query()->where('status', PaymentStatus::Pending->value)->count(),
            ],
            'recentOrders' => Order::query()->with('customer')->latest()->limit(6)->get(),
            'upcomingProjects' => Project::query()->with('manager')->whereIn('status', [ProjectStatus::Planned->value, ProjectStatus::Ongoing->value])->orderBy('event_date')->limit(6)->get(),
        ]);
    }
}
