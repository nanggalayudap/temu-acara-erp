<?php

namespace App\Modules\Tasks\Models;

use App\Models\User;
use App\Shared\Enums\TaskStatus;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskUpdate extends Model
{
    use HasUuidPrimaryKey;

    public const UPDATED_AT = null;

    protected $fillable = [
        'task_id',
        'user_id',
        'status',
        'progress_percentage',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'progress_percentage' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
