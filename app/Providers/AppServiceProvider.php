<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Agreements\Policies\AgreementPolicy;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Policies\InvoicePolicy;
use App\Modules\Finance\Policies\PaymentPolicy;
use App\Modules\Identity\Policies\UserPolicy;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Policies\OrderPolicy;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Policies\ProjectPolicy;
use App\Modules\Quotations\Models\Quotation;
use App\Modules\Quotations\Policies\QuotationPolicy;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Policies\ReviewPolicy;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Policies\TaskPolicy;
use App\Modules\Vendors\Models\Vendor;
use App\Modules\Vendors\Policies\VendorPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Quotation::class, QuotationPolicy::class);
        Gate::policy(Agreement::class, AgreementPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(Vendor::class, VendorPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
    }
}
