<?php

namespace App\Modules\Tasks\Actions;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Shared\Enums\TaskPriority;
use App\Shared\Enums\TaskStatus;
use App\Shared\Exceptions\CircularDependencyException;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class CreateOrUpdateTaskAction
{
    /**
     * @param  array{parent_task_id?: ?string, depends_on_task_id?: ?string, assigned_user_id?: ?int, assigned_vendor_id?: ?string, title: string, description?: ?string, priority?: string, status?: string, due_date?: ?string, estimated_cost?: string|int|float|null, vendor_fee?: string|int|float|null}  $data
     */
    public function execute(Project $project, array $data, User $actor, ?Task $task = null): Task
    {
        $dependsOnId = ($data['depends_on_task_id'] ?? null) ?: null;
        $parentId = ($data['parent_task_id'] ?? null) ?: null;

        if ($task !== null) {
            if ($dependsOnId === $task->id || $parentId === $task->id) {
                throw new CircularDependencyException('Task tidak boleh bergantung pada atau menjadi subtask dari dirinya sendiri.');
            }

            if ($dependsOnId !== null) {
                $this->assertNoDependencyCycle($task->id, $dependsOnId);
            }
        }

        if ($dependsOnId !== null) {
            $dependency = Task::query()->find($dependsOnId);
            if (! $dependency || $dependency->project_id !== $project->id) {
                throw new DomainException('Task dependency harus berada dalam proyek yang sama.');
            }
        }

        return DB::transaction(function () use ($project, $data, $actor, $task, $dependsOnId, $parentId): Task {
            $payload = [
                'project_id' => $project->id,
                'parent_task_id' => $parentId,
                'depends_on_task_id' => $dependsOnId,
                'assigned_user_id' => $data['assigned_user_id'] ?? null,
                'assigned_vendor_id' => $data['assigned_vendor_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'] ?? TaskPriority::Medium->value,
                'status' => $data['status'] ?? ($task?->status->value ?? TaskStatus::Todo->value),
                'due_date' => $data['due_date'] ?? null,
                'estimated_cost' => Money::fromCents(Money::toCents($data['estimated_cost'] ?? 0)),
                'vendor_fee' => isset($data['vendor_fee']) && $data['vendor_fee'] !== ''
                    ? Money::fromCents(Money::toCents($data['vendor_fee']))
                    : null,
            ];

            if ($task) {
                $old = $task->only(['title', 'status', 'depends_on_task_id', 'assigned_user_id', 'assigned_vendor_id']);
                $task->update($payload);
                AuditLogger::log('task.updated', $task, $old, $payload, $actor->id);

                return $task->fresh();
            }

            $created = Task::query()->create($payload);
            AuditLogger::log('task.created', $created, null, $payload, $actor->id);

            return $created;
        });
    }

    private function assertNoDependencyCycle(string $taskId, string $targetDependencyId): void
    {
        $visited = [$taskId => true];
        $currentId = $targetDependencyId;

        while ($currentId !== null) {
            if (isset($visited[$currentId])) {
                throw new CircularDependencyException('Terdeteksi siklus dependency antar-task.');
            }

            $visited[$currentId] = true;
            $currentId = Task::query()->whereKey($currentId)->value('depends_on_task_id');
        }
    }
}
