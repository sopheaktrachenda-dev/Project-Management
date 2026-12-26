<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;

class SprintPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        if (! $project->supportsSprints()) {
            return false;
        }

        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function view(User $user, Sprint $sprint): bool
    {
        return $this->viewAny($user, $sprint->project);
    }

    public function create(User $user, Project $project): bool
    {
        if (! $project->supportsSprints()) {
            return false;
        }

        return $user->hasRole(UserRole::Admin, UserRole::ProjectManager);
    }

    public function update(User $user, Sprint $sprint): bool
    {
        if ($sprint->isReadOnly() || ! $sprint->project->supportsSprints()) {
            return false;
        }

        return $user->hasRole(UserRole::Admin, UserRole::ProjectManager);
    }

    public function start(User $user, Sprint $sprint): bool
    {
        return $sprint->isPlanned() && $this->update($user, $sprint);
    }

    public function complete(User $user, Sprint $sprint): bool
    {
        return $sprint->isActive() && $this->update($user, $sprint);
    }

    public function delete(User $user, Sprint $sprint): bool
    {
        return $sprint->isPlanned() && $this->update($user, $sprint);
    }
}
