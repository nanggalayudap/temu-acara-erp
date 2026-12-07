<?php

namespace App\Modules\Tasks\Models;

use App\Models\User;
use App\Modules\Notifications\Models\Attachment;
use App\Modules\Projects\Models\Project;
use App\Modules\Vendors\Models\Vendor;
use App\Shared\Enums\TaskPriority;
use App\Shared\Enums\TaskStatus;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Task extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'project_id',
        'parent_task_id',
        'depends_on_task_id',
        'assigned_user_id',
        'assigned_vendor_id',
        'title',
        'description',
        'priority',
        'status',
        'progress_percentage',
        'due_date',
        'estimated_cost',
        'vendor_fee',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'progress_percentage' => 'integer',
            'due_date' => 'date',
            'estimated_cost' => 'decimal:2',
            'vendor_fee' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function parentTask(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_task_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_task_id');
    }

    public function dependsOnTask(): BelongsTo
    {
        return $this->belongsTo(self::class, 'depends_on_task_id');
    }

    public function dependentTasks(): HasMany
    {
        return $this->hasMany(self::class, 'depends_on_task_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function assignedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'assigned_vendor_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(TaskUpdate::class, 'task_id')->orderByDesc('created_at');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
