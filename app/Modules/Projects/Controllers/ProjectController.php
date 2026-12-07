<?php

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Projects\Actions\AssignProjectMemberAction;
use App\Modules\Projects\Actions\TransitionProjectStatusAction;
use App\Modules\Projects\Models\Project;
use App\Modules\Vendors\Models\Vendor;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Enums\UserRole;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $user = $request->user();

        $projects = Project::query()
            ->with(['agreement.customer', 'manager'])
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('agreement', fn ($sub) => $sub->where('customer_id', $user->id)))
            ->when($user->hasRole(UserRole::ProjectStaff->value), function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('manager_id', $user->id)
                        ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id))
                        ->orWhereHas('tasks', fn ($t) => $t->where('assigned_user_id', $user->id));
                });
            })
            ->when($user->isVendor(), function ($q) use ($user) {
                $vendorId = $user->vendorProfile?->id;
                $q->whereHas('tasks', fn ($t) => $t->where('assigned_vendor_id', $vendorId));
            })
            ->orderBy('event_date')
            ->paginate(15);

        return view('projects.index', [
            'projects' => $projects,
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        $this->authorize('view', $project);

        $user = $request->user();
        $vendorId = $user->isVendor() ? $user->vendorProfile?->id : null;

        $project->load([
            'agreement.customer',
            'agreement.invoices',
            'manager',
            'dpBypassApprover',
            'members.user',
            'review',
            'tasks' => function ($query) use ($vendorId) {
                if ($vendorId !== null) {
                    $query->where('assigned_vendor_id', $vendorId);
                }
                $query->with(['assignedUser', 'assignedVendor', 'dependsOnTask', 'updates.user']);
            },
        ]);

        $staffUsers = User::role([
            UserRole::OperationsManager->value,
            UserRole::ProjectStaff->value,
            UserRole::SuperAdmin->value,
        ])->where('is_active', true)->orderBy('name')->get();

        $vendors = Vendor::query()->where('is_active', true)->orderBy('company_name')->get();

        return view('projects.show', [
            'project' => $project,
            'allowedTransitions' => $project->status->allowedTransitions(),
            'staffUsers' => $staffUsers,
            'vendors' => $vendors,
            'isVendorView' => $user->isVendor(),
        ]);
    }

    public function transitionStatus(Request $request, Project $project, TransitionProjectStatusAction $action): RedirectResponse
    {
        $this->authorize('manage', $project);

        $data = $request->validate([
            'target_status' => ['required', Rule::in(array_column(ProjectStatus::cases(), 'value'))],
            'bypass_dp' => ['nullable', 'boolean'],
            'bypass_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $action->execute(
                $project,
                ProjectStatus::from($data['target_status']),
                $request->user(),
                $request->boolean('bypass_dp'),
                $data['bypass_reason'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['project' => $e->getMessage()]);
        }

        return back()->with('success', 'Status proyek berhasil diperbarui.');
    }

    public function assignManager(Request $request, Project $project, AssignProjectMemberAction $action): RedirectResponse
    {
        $this->authorize('manage', $project);

        $data = $request->validate([
            'manager_id' => ['required', 'exists:users,id'],
        ]);

        $manager = User::query()->findOrFail($data['manager_id']);
        $action->assignManager($project, $manager, $request->user());

        return back()->with('success', "Project Manager {$manager->name} berhasil ditugaskan.");
    }

    public function addMember(Request $request, Project $project, AssignProjectMemberAction $action): RedirectResponse
    {
        $this->authorize('manage', $project);

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role_in_project' => ['required', 'string', 'max:80'],
        ]);

        $member = User::query()->findOrFail($data['user_id']);
        $action->addMember($project, $member, $data['role_in_project'], $request->user());

        return back()->with('success', "{$member->name} ditambahkan ke tim proyek.");
    }
}
