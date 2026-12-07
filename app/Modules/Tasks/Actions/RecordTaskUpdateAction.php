<?php

namespace App\Modules\Tasks\Actions;

use App\Models\User;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\TaskUpdate;
use App\Shared\Enums\TaskStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class RecordTaskUpdateAction
{
    public function execute(Task $task, User $actor, TaskStatus $status, int $progressPercentage, string $notes): TaskUpdate
    {
        if ($status === TaskStatus::Completed && $task->dependsOnTask !== null && $task->dependsOnTask->status !== TaskStatus::Completed) {
            throw new DomainException("Task ini tidak dapat diselesaikan sebelum task prasyarat '{$task->dependsOnTask->title}' selesai.");
        }

        $clampedProgress = max(0, min(100, $progressPercentage));
        if ($status === TaskStatus::Completed) {
            $clampedProgress = 100;
        }

        return DB::transaction(function () use ($task, $actor, $status, $clampedProgress, $notes): TaskUpdate {
            $oldStatus = $task->status->value;

            $task->update([
                'status' => $status,
                'progress_percentage' => $clampedProgress,
                'completed_at' => $status === TaskStatus::Completed ? now() : null,
            ]);

            $update = TaskUpdate::query()->create([
                'task_id' => $task->id,
                'user_id' => $actor->id,
                'status' => $status->value,
                'progress_percentage' => $clampedProgress,
                'notes' => $notes,
            ]);

            $this->recalculateProjectProgress($task);

            AuditLogger::log('task.progress_updated', $task, ['status' => $oldStatus], [
                'status' => $status->value,
                'progress_percentage' => $clampedProgress,
            ], $actor->id);

            return $update;
        });
    }

    private function recalculateProjectProgress(Task $task): void
    {
        $project = $task->project;
        $tasks = $project->tasks()->where('status', '!=', TaskStatus::Cancelled->value)->get();

        if ($tasks->isEmpty()) {
            return;
        }

        $avg = (int) round($tasks->avg('progress_percentage'));
        $project->update(['progress_percentage' => $avg]);
    }
}
