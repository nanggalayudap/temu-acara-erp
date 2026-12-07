<?php

namespace App\Modules\Projects\Actions;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectMember;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class AssignProjectMemberAction
{
    public function assignManager(Project $project, User $manager, User $actor): Project
    {
        return DB::transaction(function () use ($project, $manager, $actor): Project {
            $oldManagerId = $project->manager_id;
            $project->update(['manager_id' => $manager->id]);

            AuditLogger::log('project.manager_assigned', $project, ['manager_id' => $oldManagerId], [
                'manager_id' => $manager->id,
            ], $actor->id);

            return $project->fresh();
        });
    }

    public function addMember(Project $project, User $member, string $roleInProject, User $actor): ProjectMember
    {
        return DB::transaction(function () use ($project, $member, $roleInProject, $actor): ProjectMember {
            $record = ProjectMember::query()->updateOrCreate(
                ['project_id' => $project->id, 'user_id' => $member->id],
                ['role_in_project' => $roleInProject, 'assigned_at' => now()]
            );

            AuditLogger::log('project.member_assigned', $project, null, [
                'user_id' => $member->id,
                'role_in_project' => $roleInProject,
            ], $actor->id);

            return $record;
        });
    }
}
