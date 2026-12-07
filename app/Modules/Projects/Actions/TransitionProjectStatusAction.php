<?php

namespace App\Modules\Projects\Actions;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Enums\UserRole;
use App\Shared\Exceptions\DomainException;
use App\Shared\Exceptions\InvalidStateTransitionException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class TransitionProjectStatusAction
{
    public function execute(
        Project $project,
        ProjectStatus $targetStatus,
        User $actor,
        bool $bypassDp = false,
        ?string $bypassReason = null,
    ): Project {
        $currentStatus = $project->status;

        if (! $currentStatus->canTransitionTo($targetStatus)) {
            throw new InvalidStateTransitionException('Project', $currentStatus->value, $targetStatus->value);
        }

        return DB::transaction(function () use ($project, $currentStatus, $targetStatus, $actor, $bypassDp, $bypassReason): Project {
            $update = ['status' => $targetStatus];

            if ($targetStatus === ProjectStatus::Ongoing) {
                if (! $project->dp_verified) {
                    $canBypass = $actor->hasAnyRole([
                        UserRole::SuperAdmin->value,
                        UserRole::OperationsManager->value,
                    ]);

                    if (! $bypassDp || ! $canBypass || trim((string) $bypassReason) === '') {
                        throw new DomainException('Proyek tidak dapat dimulai sebelum pembayaran DP diverifikasi (kecuali dengan approval pengecualian resmi oleh Operations Manager).');
                    }

                    $update['dp_bypass_approved_by'] = $actor->id;
                    $update['dp_bypass_reason'] = trim((string) $bypassReason);
                }

                if ($project->started_at === null) {
                    $update['started_at'] = now();
                }
            }

            if ($targetStatus === ProjectStatus::Completed) {
                $update['completed_at'] = now();
                $update['progress_percentage'] = 100;
            }

            $project->update($update);

            AuditLogger::log('project.status_changed', $project, ['status' => $currentStatus->value], [
                'status' => $targetStatus->value,
                'dp_verified' => $project->dp_verified,
                'dp_bypass_reason' => $update['dp_bypass_reason'] ?? null,
            ], $actor->id);

            return $project->fresh();
        });
    }
}
