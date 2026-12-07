<?php

use App\Modules\Agreements\Controllers\AgreementController;
use App\Modules\Catalog\Controllers\CatalogController;
use App\Modules\Dashboard\Controllers\DashboardController;
use App\Modules\Finance\Controllers\InvoiceController;
use App\Modules\Finance\Controllers\PaymentController;
use App\Modules\Identity\Controllers\AuthController;
use App\Modules\Identity\Controllers\ProfileController;
use App\Modules\Identity\Controllers\UserManagementController;
use App\Modules\Notifications\Controllers\AttachmentController;
use App\Modules\Notifications\Controllers\AuditLogController;
use App\Modules\Notifications\Controllers\NotificationController;
use App\Modules\Orders\Controllers\OrderController;
use App\Modules\Projects\Controllers\ProjectController;
use App\Modules\Quotations\Controllers\QuotationController;
use App\Modules\Reviews\Controllers\ReviewController;
use App\Modules\Tasks\Controllers\TaskController;
use App\Modules\Vendors\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/invoices/{invoice}/verify', [InvoiceController::class, 'verify'])->name('invoices.verify');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile & Identity
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
        Route::post('/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('toggle-active');
    });

    // Service Catalog
    Route::prefix('catalog')->name('catalog.')->group(function () {
        Route::get('/', [CatalogController::class, 'index'])->name('index');
        Route::post('/categories', [CatalogController::class, 'storeCategory'])->name('categories.store');
        Route::post('/items', [CatalogController::class, 'storeItem'])->name('items.store');
        Route::post('/packages', [CatalogController::class, 'storePackage'])->name('packages.store');
        Route::post('/packages/{package}/toggle', [CatalogController::class, 'togglePackage'])->name('packages.toggle');
    });

    // Orders
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/create', [OrderController::class, 'create'])->name('create');
        Route::post('/', [OrderController::class, 'store'])->name('store');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::post('/{order}/status', [OrderController::class, 'transitionStatus'])->name('status');
        Route::post('/{order}/attachments', [OrderController::class, 'uploadAttachment'])->name('attachments.store');
    });

    // Quotations
    Route::prefix('quotations')->name('quotations.')->group(function () {
        Route::get('/', [QuotationController::class, 'index'])->name('index');
        Route::get('/orders/{order}/create', [QuotationController::class, 'create'])->name('create');
        Route::post('/orders/{order}', [QuotationController::class, 'store'])->name('store');
        Route::get('/{quotation}', [QuotationController::class, 'show'])->name('show');
        Route::post('/{quotation}/send', [QuotationController::class, 'send'])->name('send');
        Route::post('/{quotation}/approve', [QuotationController::class, 'approve'])->name('approve');
        Route::post('/{quotation}/respond', [QuotationController::class, 'respond'])->name('respond');
        Route::post('/{quotation}/comments', [QuotationController::class, 'addComment'])->name('comments.store');
    });

    // Agreements
    Route::prefix('agreements')->name('agreements.')->group(function () {
        Route::get('/', [AgreementController::class, 'index'])->name('index');
        Route::get('/{agreement}', [AgreementController::class, 'show'])->name('show');
        Route::get('/{agreement}/pdf', [AgreementController::class, 'downloadPdf'])->name('pdf');
        Route::post('/{agreement}/amendments', [AgreementController::class, 'requestAmendment'])->name('amendments.store');
        Route::post('/{agreement}/amendments/{amendment}/approve', [AgreementController::class, 'approveAmendment'])->name('amendments.approve');
    });

    // Projects & Tasks
    Route::prefix('projects')->name('projects.')->group(function () {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
        Route::post('/{project}/status', [ProjectController::class, 'transitionStatus'])->name('status');
        Route::post('/{project}/manager', [ProjectController::class, 'assignManager'])->name('manager');
        Route::post('/{project}/members', [ProjectController::class, 'addMember'])->name('members.store');
        Route::post('/{project}/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::post('/{project}/review', [ReviewController::class, 'store'])->name('review.store');
        Route::post('/{project}/evaluation', [ReviewController::class, 'saveEvaluation'])->name('evaluation.store');
    });

    Route::prefix('tasks')->name('tasks.')->group(function () {
        Route::get('/', [TaskController::class, 'index'])->name('index');
        Route::put('/{task}', [TaskController::class, 'update'])->name('update');
        Route::post('/{task}/updates', [TaskController::class, 'recordUpdate'])->name('updates.store');
    });

    // Vendors
    Route::prefix('vendors')->name('vendors.')->group(function () {
        Route::get('/', [VendorController::class, 'index'])->name('index');
        Route::post('/', [VendorController::class, 'store'])->name('store');
        Route::get('/{vendor}', [VendorController::class, 'show'])->name('show');
        Route::post('/{vendor}/services', [VendorController::class, 'storeService'])->name('services.store');
    });

    // Finance
    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::post('/', [InvoiceController::class, 'store'])->name('store');
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
        Route::get('/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('pdf');
        Route::post('/{invoice}/issue', [InvoiceController::class, 'issue'])->name('issue');
        Route::post('/{invoice}/void', [InvoiceController::class, 'void'])->name('void');
        Route::post('/{invoice}/payments', [InvoiceController::class, 'recordPayment'])->name('payments.store');
    });

    Route::prefix('payments')->name('payments.')->group(function () {
        Route::post('/{payment}/verify', [PaymentController::class, 'verify'])->name('verify');
        Route::post('/{payment}/reject', [PaymentController::class, 'reject'])->name('reject');
    });

    // Reviews, Notifications, Attachments, Audit Logs
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
});
