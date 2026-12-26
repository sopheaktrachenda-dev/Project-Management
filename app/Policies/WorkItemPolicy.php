<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;

class WorkItemPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function view(User $user, WorkItem $workItem): bool
    {
        return app(ProjectPolicy::class)->view($user, $workItem->project);
    }

    public function create(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function update(User $user, WorkItem $workItem): bool
    {
        if ($workItem->sprint !== null && $workItem->sprint->isReadOnly()) {
            return false;
        }

        return app(ProjectPolicy::class)->view($user, $workItem->project);
    }

    public function move(User $user, WorkItem $workItem): bool
    {
        if ($workItem->sprint !== null && $workItem->sprint->isReadOnly()) {
            return false;
        }

        return app(ProjectPolicy::class)->view($user, $workItem->project);
    }

    public function reorder(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function delete(User $user, WorkItem $workItem): bool
    {
        if ($workItem->sprint !== null && $workItem->sprint->isReadOnly()) {
            return false;
        }

        return $user->canManageProjects() || $workItem->reporter_id === $user->id;
    }
}
