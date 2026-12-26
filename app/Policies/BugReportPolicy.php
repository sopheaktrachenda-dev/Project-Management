<?php

namespace App\Policies;

use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;

class BugReportPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function view(User $user, BugReport $bugReport): bool
    {
        return app(ProjectPolicy::class)->view($user, $bugReport->project);
    }

    public function create(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->view($user, $project);
    }
}
