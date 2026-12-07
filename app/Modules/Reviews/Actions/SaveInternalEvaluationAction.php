<?php

namespace App\Modules\Reviews\Actions;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Modules\Reviews\Models\Review;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class SaveInternalEvaluationAction
{
    public function execute(Project $project, User $evaluator, string $evaluation): Review
    {
        return DB::transaction(function () use ($project, $evaluator, $evaluation): Review {
            $review = $project->review;

            if ($review === null) {
                $review = Review::query()->create([
                    'project_id' => $project->id,
                    'customer_id' => $project->agreement->customer_id,
                    'overall_rating' => 5,
                    'is_published' => false,
                    'internal_evaluation' => $evaluation,
                    'evaluated_by' => $evaluator->id,
                    'evaluated_at' => now(),
                ]);
            } else {
                $review->update([
                    'internal_evaluation' => $evaluation,
                    'evaluated_by' => $evaluator->id,
                    'evaluated_at' => now(),
                ]);
            }

            AuditLogger::log('review.internal_evaluation_saved', $review, null, [
                'evaluated_by' => $evaluator->id,
            ], $evaluator->id);

            return $review->fresh();
        });
    }
}
