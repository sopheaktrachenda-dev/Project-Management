<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Enums\SprintStatus;
use App\Http\Requests\CompleteSprintRequest;
use App\Http\Requests\StartSprintRequest;
use App\Http\Requests\StoreSprintRequest;
use App\Http\Requests\UpdateSprintRequest;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\WorkItem;
use App\Services\SprintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SprintController extends Controller
{
    public function index(Project $project): View
    {
        Gate::authorize('viewAny', [Sprint::class, $project]);

        $sprints = $project->sprints()
            ->with(['workItems' => fn ($query) => $query->with(['assignee', 'epic'])])
            ->orderByDesc('start_date')
            ->get();

        $backlogItems = $project->workItems()
            ->whereNull('sprint_id')
            ->with('assignee')
            ->orderBy('backlog_order')
            ->get();

        $hasActiveSprint = $sprints->contains(fn (Sprint $sprint) => $sprint->isActive());

        return view('sprints.index', compact('project', 'sprints', 'backlogItems', 'hasActiveSprint'));
    }

    public function store(StoreSprintRequest $request, Project $project, SprintService $sprintService): RedirectResponse
    {
        $sprint = $sprintService->create($project, $request->validated());

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', "Sprint '{$sprint->name}' created.");
    }

    public function show(Project $project, Sprint $sprint, SprintService $sprintService): View
    {
        Gate::authorize('view', $sprint);

        $sprint->load(['workItems' => fn ($query) => $query->with(['assignee', 'epic'])]);

        $availableBacklog = $sprint->isReadOnly()
            ? collect()
            : $project->workItems()
                ->whereNull('sprint_id')
                ->with('assignee')
                ->orderBy('backlog_order')
                ->get();

        $otherPlannedSprints = $project->sprints()
            ->where('status', SprintStatus::Planned->value)
            ->whereKeyNot($sprint->id)
            ->orderBy('start_date')
            ->get();

        $unfinishedItems = $sprint->workItems->filter(fn (WorkItem $item) => $item->status !== ItemStatus::Done)->values();
        $checklist = $sprint->isPlanned() ? $sprintService->startChecklist($sprint) : null;
        $hasOtherActive = $project->sprints()
            ->where('status', SprintStatus::Active->value)
            ->whereKeyNot($sprint->id)
            ->exists();

        return view('sprints.show', compact(
            'project',
            'sprint',
            'availableBacklog',
            'otherPlannedSprints',
            'unfinishedItems',
            'checklist',
            'hasOtherActive',
        ));
    }

    public function update(
        UpdateSprintRequest $request,
        Project $project,
        Sprint $sprint,
        SprintService $sprintService,
    ): RedirectResponse {
        $sprintService->update($sprint, $request->validated());

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', 'Sprint updated.');
    }

    public function addItem(
        Request $request,
        Project $project,
        Sprint $sprint,
        SprintService $sprintService,
    ): RedirectResponse {
        Gate::authorize('update', $sprint);

        $validated = $request->validate([
            'work_item_id' => ['required', 'integer', 'exists:work_items,id'],
        ]);

        $item = $project->workItems()->findOrFail($validated['work_item_id']);
        $sprintService->addItem($sprint, $item);

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', "Added {$item->key} to {$sprint->name}.");
    }

    public function removeItem(
        Project $project,
        Sprint $sprint,
        WorkItem $workItem,
        SprintService $sprintService,
    ): RedirectResponse {
        Gate::authorize('update', $sprint);
        $sprintService->removeItem($sprint, $workItem);

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', "Moved {$workItem->key} back to backlog.");
    }

    public function start(
        StartSprintRequest $request,
        Project $project,
        Sprint $sprint,
        SprintService $sprintService,
    ): RedirectResponse {
        $sprintService->start(
            $sprint,
            (int) $request->validated('capacity_points'),
            $request->validated('over_capacity_note'),
        );

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', "Sprint '{$sprint->name}' is now Active.");
    }

    public function complete(
        CompleteSprintRequest $request,
        Project $project,
        Sprint $sprint,
        SprintService $sprintService,
    ): RedirectResponse {
        $sprintService->complete($sprint, $request->validated('destinations') ?? []);

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', "Sprint '{$sprint->name}' completed and locked as read-only.");
    }

    public function destroy(Project $project, Sprint $sprint, SprintService $sprintService): RedirectResponse
    {
        Gate::authorize('delete', $sprint);

        $name = $sprint->name;
        $sprintService->deletePlanned($sprint);

        return redirect()
            ->route('projects.sprints.index', $project)
            ->with('status', "Deleted planned sprint '{$name}'. Its items were moved to the top of the backlog.");
    }
}
