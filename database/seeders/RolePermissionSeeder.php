<?php

namespace Database\Seeders;

use App\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.manage',
            'catalog.view',
            'catalog.manage',
            'orders.view',
            'orders.create',
            'orders.review',
            'quotations.view',
            'quotations.create',
            'quotations.approve',
            'agreements.view',
            'agreements.amend',
            'projects.view',
            'projects.manage',
            'projects.bypass_dp',
            'tasks.view',
            'tasks.manage',
            'vendors.view',
            'vendors.manage',
            'finance.view',
            'finance.manage',
            'reviews.view',
            'reviews.evaluate',
            'audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $roleMap = [
            UserRole::SuperAdmin->value => $permissions,
            UserRole::AdminSales->value => [
                'catalog.view', 'catalog.manage', 'orders.view', 'orders.create', 'orders.review',
                'quotations.view', 'quotations.create', 'agreements.view', 'agreements.amend',
                'projects.view', 'vendors.view', 'finance.view', 'reviews.view', 'reviews.evaluate',
            ],
            UserRole::OperationsManager->value => [
                'catalog.view', 'catalog.manage', 'orders.view', 'orders.review',
                'quotations.view', 'quotations.approve', 'agreements.view', 'agreements.amend',
                'projects.view', 'projects.manage', 'projects.bypass_dp',
                'tasks.view', 'tasks.manage', 'vendors.view', 'vendors.manage',
                'finance.view', 'reviews.view', 'reviews.evaluate', 'audit.view',
            ],
            UserRole::Finance->value => [
                'orders.view', 'quotations.view', 'agreements.view', 'projects.view',
                'vendors.view', 'finance.view', 'finance.manage',
            ],
            UserRole::ProjectStaff->value => [
                'projects.view', 'tasks.view', 'vendors.view',
            ],
            UserRole::Vendor->value => [
                'projects.view', 'tasks.view', 'vendors.view',
            ],
            UserRole::Customer->value => [
                'catalog.view', 'orders.view', 'orders.create', 'quotations.view',
                'agreements.view', 'projects.view', 'finance.view', 'reviews.view',
            ],
        ];

        foreach ($roleMap as $roleName => $rolePermissions) {
            $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($rolePermissions);
        }
    }
}
