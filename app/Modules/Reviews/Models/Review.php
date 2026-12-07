<?php

namespace App\Modules\Reviews\Models;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'project_id',
        'customer_id',
        'overall_rating',
        'aspect_ratings',
        'comment',
        'is_published',
        'internal_evaluation',
        'evaluated_by',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_rating' => 'integer',
            'aspect_ratings' => 'array',
            'is_published' => 'boolean',
            'evaluated_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
