<?php

namespace App\Models;

use App\Modules\Orders\Models\Order;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Vendors\Models\Vendor;
use App\Shared\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function managedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'manager_id');
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_user_id');
    }

    public function vendorProfile(): HasOne
    {
        return $this->hasOne(Vendor::class, 'user_id');
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(UserRole::Customer->value);
    }

    public function isVendor(): bool
    {
        return $this->hasRole(UserRole::Vendor->value);
    }

    public function isInternalStaff(): bool
    {
        return $this->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::AdminSales->value,
            UserRole::OperationsManager->value,
            UserRole::Finance->value,
            UserRole::ProjectStaff->value,
        ]);
    }

    public function primaryRoleLabel(): string
    {
        $roleName = $this->roles->first()?->name;
        if (! $roleName) {
            return 'User';
        }

        $enum = UserRole::tryFrom($roleName);

        return $enum?->label() ?? $roleName;
    }
}
