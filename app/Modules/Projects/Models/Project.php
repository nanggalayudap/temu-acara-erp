<?php

namespace App\Modules\Projects\Models;

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Notifications\Models\Attachment;
use App\Modules\Reviews\Models\Review;
use App\Modules\Tasks\Models\Task;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Project extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'project_number',
        'agreement_id',
        'manager_id',
        'name',
        'event_date',
        'event_end_date',
        'location',
        'status',
        'dp_verified',
        'dp_bypass_approved_by',
        'dp_bypass_reason',
        'progress_percentage',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'event_end_date' => 'date',
            'status' => ProjectStatus::class,
            'dp_verified' => 'boolean',
            'progress_percentage' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class, 'agreement_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function dpBypassApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dp_bypass_approved_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class, 'project_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'project_id')->orderBy('due_date');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'project_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
