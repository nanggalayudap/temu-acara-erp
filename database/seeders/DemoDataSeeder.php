<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Catalog\Actions\SaveServiceCategoryAction;
use App\Modules\Catalog\Actions\SaveServiceItemAction;
use App\Modules\Catalog\Actions\SaveServicePackageAction;
use App\Modules\Orders\Actions\CreateOrderAction;
use App\Modules\Quotations\Actions\CreateQuotationAction;
use App\Modules\Quotations\Actions\RespondQuotationAction;
use App\Modules\Quotations\Actions\SendQuotationAction;
use App\Modules\Tasks\Actions\CreateOrUpdateTaskAction;
use App\Modules\Vendors\Actions\SaveVendorAction;
use App\Modules\Vendors\Actions\SaveVendorServiceAction;
use App\Shared\Enums\TaskPriority;
use App\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $users = [
            UserRole::SuperAdmin->value => ['name' => 'Raka Pratama (Super Admin)', 'email' => 'admin@temuacara.test', 'phone' => '0811000001'],
            UserRole::AdminSales->value => ['name' => 'Nadia Kusuma (Sales)', 'email' => 'sales@temuacara.test', 'phone' => '0811000002'],
            UserRole::OperationsManager->value => ['name' => 'Bima Santoso (Ops Manager)', 'email' => 'ops@temuacara.test', 'phone' => '0811000003'],
            UserRole::Finance->value => ['name' => 'Sinta Wijaya (Finance)', 'email' => 'finance@temuacara.test', 'phone' => '0811000004'],
            UserRole::ProjectStaff->value => ['name' => 'Dimas Putra (Project Staff)', 'email' => 'staff@temuacara.test', 'phone' => '0811000005'],
            UserRole::Vendor->value => ['name' => 'Harmoni Audio Visual', 'email' => 'vendor@temuacara.test', 'phone' => '0811000006'],
            UserRole::Customer->value => ['name' => 'PT Nusantara Digital', 'email' => 'customer@temuacara.test', 'phone' => '0811000007'],
        ];

        $seededUsers = [];
        foreach ($users as $role => $info) {
            $user = User::query()->firstOrCreate(
                ['email' => $info['email']],
                [
                    'name' => $info['name'],
                    'phone' => $info['phone'],
                    'password' => $password,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles([$role]);
            $seededUsers[$role] = $user;
        }

        // Catalog
        $catAction = app(SaveServiceCategoryAction::class);
        $itemAction = app(SaveServiceItemAction::class);
        $pkgAction = app(SaveServicePackageAction::class);

        $corpCat = $catAction->execute(['name' => 'Corporate Event', 'description' => 'Konferensi, gala dinner, dan peluncuran produk.', 'sort_order' => 1]);
        $wedCat = $catAction->execute(['name' => 'Wedding & Private', 'description' => 'Pernikahan intim hingga resepsi skala besar.', 'sort_order' => 2]);

        $stageItem = $itemAction->execute([
            'category_id' => $corpCat->id,
            'sku' => 'STG-001',
            'name' => 'Panggung Modular & Backdrop LED 6x3m',
            'unit' => 'paket',
            'unit_price' => 25000000,
            'cost_price' => 17500000,
        ]);

        $soundItem = $itemAction->execute([
            'category_id' => $corpCat->id,
            'sku' => 'AUD-001',
            'name' => 'Sistem Tata Suara Line Array 10.000W',
            'unit' => 'hari',
            'unit_price' => 12000000,
            'cost_price' => 8000000,
        ]);

        $cateringItem = $itemAction->execute([
            'category_id' => $corpCat->id,
            'sku' => 'CAT-001',
            'name' => 'Gala Dinner Buffet Premium',
            'unit' => 'pax',
            'unit_price' => 350000,
            'cost_price' => 240000,
        ]);

        $corpPkg = $pkgAction->execute([
            'category_id' => $corpCat->id,
            'name' => 'Corporate Summit & Gala 200 Pax',
            'base_price' => 107000000,
            'capacity_min' => 150,
            'capacity_max' => 300,
            'description' => 'Paket lengkap produksi panggung LED, tata suara, dan jamuan gala dinner.',
        ], [
            ['service_item_id' => $stageItem->id, 'quantity' => 1],
            ['service_item_id' => $soundItem->id, 'quantity' => 1],
            ['service_item_id' => $cateringItem->id, 'quantity' => 200],
        ]);

        $pkgAction->execute([
            'category_id' => $wedCat->id,
            'name' => 'Intimate Garden Wedding 100 Pax',
            'base_price' => 65000000,
            'capacity_min' => 50,
            'capacity_max' => 120,
            'description' => 'Dekorasi taman, MC profesional, tata suara akustik, dan koordinasi hari-H.',
        ]);

        // Vendor
        $vendor = app(SaveVendorAction::class)->execute([
            'user_id' => $seededUsers[UserRole::Vendor->value]->id,
            'company_name' => 'CV Harmoni Audio Visual',
            'contact_name' => 'Andi Wijaya',
            'email' => 'vendor@temuacara.test',
            'phone' => '0811000006',
            'category' => 'Audio Visual & Lighting',
            'address' => 'Jakarta Selatan',
        ]);

        app(SaveVendorServiceAction::class)->execute($vendor, [
            'service_name' => 'Rental Line Array & Lighting Rigging',
            'unit' => 'hari',
            'base_rate' => 8000000,
        ]);

        // Sample End-to-End Flow: Order -> Quotation -> Agreement -> Project -> Tasks
        $customer = $seededUsers[UserRole::Customer->value];
        $sales = $seededUsers[UserRole::AdminSales->value];
        $ops = $seededUsers[UserRole::OperationsManager->value];
        $staff = $seededUsers[UserRole::ProjectStaff->value];

        $order = app(CreateOrderAction::class)->execute($customer, [
            'package_id' => $corpPkg->id,
            'event_name' => 'Nusantara Tech Summit 2027',
            'event_type' => 'Corporate Conference',
            'event_date' => now()->addDays(45)->toDateString(),
            'location' => 'Ballroom Hotel Mulia, Jakarta',
            'estimated_guests' => 200,
            'budget_estimate' => 120000000,
            'requirements' => 'Membutuhkan registrasi QR, panggung LED, dan live streaming.',
        ]);

        $quotation = app(CreateQuotationAction::class)->execute($order, $sales, [
            'discount_amount' => 2000000,
            'discount_reason' => 'Mitra korporat tahunan',
            'tax_rate' => '11.00',
        ], [
            [
                'service_item_id' => $stageItem->id,
                'item_name' => $stageItem->name,
                'unit' => $stageItem->unit,
                'quantity' => 1,
                'unit_price' => 25000000,
                'cost_price' => 17500000,
            ],
            [
                'service_item_id' => $soundItem->id,
                'item_name' => $soundItem->name,
                'unit' => $soundItem->unit,
                'quantity' => 1,
                'unit_price' => 12000000,
                'cost_price' => 8000000,
            ],
            [
                'service_item_id' => $cateringItem->id,
                'item_name' => $cateringItem->name,
                'unit' => $cateringItem->unit,
                'quantity' => 200,
                'unit_price' => 350000,
                'cost_price' => 240000,
            ],
        ]);

        if ($quotation->requires_manager_approval) {
            $quotation->update(['approved_by' => $ops->id, 'approved_at' => now()]);
        }

        app(SendQuotationAction::class)->execute($quotation->fresh(), $sales);
        $agreement = app(RespondQuotationAction::class)->accept($quotation->fresh(), $customer);

        $project = $agreement->project;
        $project->update(['manager_id' => $ops->id]);

        $task1 = app(CreateOrUpdateTaskAction::class)->execute($project, [
            'title' => 'Survey Teknis Venue & Loading Dock',
            'priority' => TaskPriority::High->value,
            'assigned_user_id' => $staff->id,
            'due_date' => now()->addDays(10)->toDateString(),
            'estimated_cost' => 1500000,
        ], $ops);

        app(CreateOrUpdateTaskAction::class)->execute($project, [
            'title' => 'Instalasi Audio Visual & LED Stage',
            'priority' => TaskPriority::Urgent->value,
            'assigned_vendor_id' => $vendor->id,
            'depends_on_task_id' => $task1->id,
            'due_date' => now()->addDays(43)->toDateString(),
            'estimated_cost' => 25500000,
            'vendor_fee' => 20000000,
        ], $ops);
    }
}
