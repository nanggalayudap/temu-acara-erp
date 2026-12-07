<?php

namespace App\Modules\Reviews\Actions;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Modules\Reviews\Models\Review;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class SubmitReviewAction
{
    /**
     * @param  array{overall_rating: int, aspect_ratings?: array<string, int>, comment?: ?string}  $data
     */
    public function execute(Project $project, User $customer, array $data): Review
    {
        if ($project->status !== ProjectStatus::Completed) {
            throw new DomainException('Ulasan hanya dapat diberikan setelah proyek berstatus Completed.');
        }

        if ($project->agreement?->customer_id !== $customer->id) {
            throw new DomainException('Hanya pelanggan pemilik acara yang dapat memberikan ulasan.');
        }

        return DB::transaction(function () use ($project, $customer, $data): Review {
            $review = Review::query()->updateOrCreate(
                ['project_id' => $project->id],
                [
                    'customer_id' => $customer->id,
                    'overall_rating' => max(1, min(5, (int) $data['overall_rating'])),
                    'aspect_ratings' => $data['aspect_ratings'] ?? [],
                    'comment' => $data['comment'] ?? null,
                    'is_published' => true,
                ]
            );

            AuditLogger::log('review.submitted', $review, null, [
                'project_id' => $project->id,
                'overall_rating' => $review->overall_rating,
            ], $customer->id);

            return $review;
        });
    }
}
