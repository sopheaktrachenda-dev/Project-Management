<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        if (! $user->role->isRestrictedToAssignedProjects()) {
            return true;
        }

        return $user->belongsToProject($project);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::ProjectManager);
    }

    public function update(User $user, Project $project): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::ProjectManager);
    }

    public function activate(User $user, Project $project): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::ProjectManager);
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::ProjectManager);
    }

    public function manageWipLimits(User $user, Project $project): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::ProjectManager);
    }

    public function viewSprints(User $user, Project $project): bool
    {
        return $project->supportsSprints() && $this->view($user, $project);
    }
}
