<?php

namespace App\Shared\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case AdminSales = 'admin_sales';
    case OperationsManager = 'operations_manager';
    case Finance = 'finance';
    case ProjectStaff = 'project_staff';
    case Vendor = 'vendor';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminSales => 'Admin / Sales',
            self::OperationsManager => 'Operations Manager',
            self::Finance => 'Finance',
            self::ProjectStaff => 'Project Staff',
            self::Vendor => 'Vendor',
            self::Customer => 'Customer',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
