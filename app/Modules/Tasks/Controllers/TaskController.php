<?php

namespace App\Modules\Tasks\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Actions\CreateOrUpdateTaskAction;
use App\Modules\Tasks\Actions\RecordTaskUpdateAction;
use App\Modules\Tasks\Models\Task;
use App\Shared\Enums\TaskPriority;
use App\Shared\Enums\TaskStatus;
use App\Shared\Enums\UserRole;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $tasks = Task::query()
            ->with(['project', 'assignedUser', 'assignedVendor', 'dependsOnTask'])
            ->when($user->isVendor(), function ($q) use ($user) {
                $vendorId = $user->vendorProfile?->id;
                $q->where('assigned_vendor_id', $vendorId);
            })
            ->when($user->hasRole(UserRole::ProjectStaff->value), function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('assigned_user_id', $user->id)
                        ->orWhereHas('project', fn ($p) => $p->where('manager_id', $user->id));
                });
            })
            ->orderBy('due_date')
            ->paginate(20);

        return view('tasks.index', [
            'tasks' => $tasks,
            'isVendorView' => $user->isVendor(),
        ]);
    }

    public function store(Request $request, Project $project, CreateOrUpdateTaskAction $action): RedirectResponse
    {
        $this->authorize('manage', $project);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'parent_task_id' => ['nullable', 'uuid', 'exists:tasks,id'],
            'depends_on_task_id' => ['nullable', 'uuid', 'exists:tasks,id'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
            'assigned_vendor_id' => ['nullable', 'uuid', 'exists:vendors,id'],
            'priority' => ['required', Rule::in(array_column(TaskPriority::cases(), 'value'))],
            'due_date' => ['nullable', 'date'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'vendor_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $action->execute($project, $data, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['task' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Task berhasil ditambahkan.');
    }

    public function update(Request $request, Task $task, CreateOrUpdateTaskAction $action): RedirectResponse
    {
        $this->authorize('manage', $task);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'depends_on_task_id' => ['nullable', 'uuid', 'exists:tasks,id'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
            'assigned_vendor_id' => ['nullable', 'uuid', 'exists:vendors,id'],
            'priority' => ['required', Rule::in(array_column(TaskPriority::cases(), 'value'))],
            'due_date' => ['nullable', 'date'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'vendor_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $action->execute($task->project, $data, $request->user(), $task);
        } catch (DomainException $e) {
            return back()->withErrors(['task' => $e->getMessage()]);
        }

        return back()->with('success', 'Task berhasil diperbarui.');
    }

    public function recordUpdate(Request $request, Task $task, RecordTaskUpdateAction $action): RedirectResponse
    {
        $this->authorize('updateProgress', $task);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(TaskStatus::cases(), 'value'))],
            'progress_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $action->execute(
                $task,
                $request->user(),
                TaskStatus::from($data['status']),
                (int) $data['progress_percentage'],
                $data['notes'],
            );
        } catch (DomainException $e) {
            return back()->withErrors(['task' => $e->getMessage()]);
        }

        return back()->with('success', 'Progres task berhasil dicatat.');
    }
}
