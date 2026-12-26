<?php

namespace App\Http\Controllers;

use App\Enums\BugEnvironment;
use App\Enums\BugSeverity;
use App\Enums\UserRole;
use App\Http\Requests\StoreBugReportRequest;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;
use App\Services\BugRoutingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BugReportController extends Controller
{
    public function index(Project $project): View
    {
        Gate::authorize('viewAny', [BugReport::class, $project]);

        $bugs = $project->bugReports()
            ->with(['workItem.sprint', 'relatedItem.assignee', 'reporter'])
            ->latest()
            ->get();

        return view('bugs.index', compact('project', 'bugs'));
    }

    public function create(Project $project): View
    {
        Gate::authorize('create', [BugReport::class, $project]);

        $items = $project->workItems()
            ->with('assignee')
            ->orderBy('key')
            ->get();

        $pmAndPo = User::query()
            ->whereIn('role', [UserRole::ProjectManager->value, UserRole::ProductOwner->value])
            ->orderBy('role')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->shortLabel(),
            ])
            ->values();

        $activeSprint = $project->supportsSprints() ? $project->activeSprint()->first() : null;

        return view('bugs.create', [
            'project' => $project,
            'items' => $items,
            'severities' => BugSeverity::cases(),
            'environments' => BugEnvironment::cases(),
            'pmAndPo' => $pmAndPo,
            'activeSprint' => $activeSprint,
        ]);
    }

    public function store(
        StoreBugReportRequest $request,
        Project $project,
        BugRoutingService $routingService,
    ): RedirectResponse {
        $bug = $routingService->report($project, $request->validated(), $request->user());

        return redirect()
            ->route('projects.bugs.index', $project)
            ->with('status', "Bug {$bug->workItem?->key} reported ({$bug->severity->code()}): {$bug->routing_flag}");
    }
}
