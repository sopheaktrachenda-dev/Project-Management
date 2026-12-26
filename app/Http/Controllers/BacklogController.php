<?php

namespace App\Http\Controllers;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Http\Requests\ReorderBacklogRequest;
use App\Http\Requests\StoreWorkItemRequest;
use App\Http\Requests\UpdateWorkItemRequest;
use App\Models\Project;
use App\Models\WorkItem;
use App\Services\BoardTransitionService;
use App\Services\ItemKeyGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BacklogController extends Controller
{
    public function index(Request $request, Project $project): View
    {
        Gate::authorize('viewAny', [WorkItem::class, $project]);

        $filterType = $request->query('type');
        $filterSprint = $request->query('sprint', 'all');

        $itemsQuery = $project->workItems()
            ->with(['epic', 'assignee', 'sprint', 'blockedOwner'])
            ->orderBy('backlog_order')
            ->orderBy('id');

        if ($filterType && ItemType::tryFrom($filterType)) {
            $itemsQuery->where('type', $filterType);
        }

        if ($filterSprint === 'backlog') {
            $itemsQuery->whereNull('sprint_id');
        } elseif ($filterSprint !== 'all' && ctype_digit((string) $filterSprint)) {
            $itemsQuery->where('sprint_id', (int) $filterSprint);
        }

        $items = $itemsQuery->get();
        $epics = $project->workItems()->where('type', ItemType::Epic->value)->orderBy('key')->get();
        $sprints = $project->supportsSprints()
            ? $project->sprints()->where('status', '!=', 'completed')->orderBy('start_date')->get()
            : collect();
        $members = $project->members()->orderBy('name')->get();

        return view('backlog.index', [
            'project' => $project,
            'items' => $items,
            'epics' => $epics,
            'sprints' => $sprints,
            'members' => $members,
            'types' => ItemType::cases(),
            'priorities' => ItemPriority::cases(),
            'statuses' => ItemStatus::ordered(),
            'filterType' => $filterType,
            'filterSprint' => $filterSprint,
        ]);
    }

    public function store(
        StoreWorkItemRequest $request,
        Project $project,
        ItemKeyGenerator $keyGenerator,
    ): RedirectResponse {
        $data = $request->validated();
        $maxOrder = (int) $project->workItems()->max('backlog_order');
        $status = ! empty($data['status']) ? ItemStatus::from($data['status']) : ItemStatus::Todo;

        $item = WorkItem::create([
            'project_id' => $project->id,
            'key' => $keyGenerator->nextForProject($project),
            'epic_id' => $data['epic_id'] ?? null,
            'sprint_id' => $project->supportsSprints() ? ($data['sprint_id'] ?? null) : null,
            'type' => ItemType::from($data['type']),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'acceptance_criteria' => $data['acceptance_criteria'] ?? null,
            'story_points' => $data['story_points'] ?? null,
            'priority' => ItemPriority::from($data['priority']),
            'assignee_id' => $data['assignee_id'] ?? null,
            'reporter_id' => $request->user()->id,
            'status' => $status,
            'backlog_order' => $maxOrder + 1,
            'status_changed_at' => now(),
            'started_at' => $status === ItemStatus::InProgress ? now() : null,
            'done_at' => $status === ItemStatus::Done ? now() : null,
        ]);

        return redirect()
            ->route('projects.backlog.index', $project)
            ->with('status', "Created {$item->key}: {$item->title}");
    }

    public function edit(Project $project, WorkItem $workItem): View
    {
        Gate::authorize('view', $workItem);

        $workItem->load(['epic', 'assignee', 'sprint', 'blockedOwner', 'statusHistories.actor']);
        $epics = $project->workItems()
            ->where('type', ItemType::Epic->value)
            ->whereKeyNot($workItem->id)
            ->orderBy('key')
            ->get();
        $sprints = $project->supportsSprints()
            ? $project->sprints()->where('status', '!=', 'completed')->orderBy('start_date')->get()
            : collect();
        $members = $project->members()->orderBy('name')->get();

        return view('backlog.edit', [
            'project' => $project,
            'item' => $workItem,
            'epics' => $epics,
            'sprints' => $sprints,
            'members' => $members,
            'types' => ItemType::cases(),
            'priorities' => ItemPriority::cases(),
            'statuses' => ItemStatus::ordered(),
        ]);
    }

    public function update(
        UpdateWorkItemRequest $request,
        Project $project,
        WorkItem $workItem,
        BoardTransitionService $transitions,
    ): RedirectResponse {
        $data = $request->validated();

        $workItem->update([
            'type' => ItemType::from($data['type']),
            'epic_id' => $data['epic_id'] ?? null,
            'sprint_id' => $project->supportsSprints() ? ($data['sprint_id'] ?? null) : null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'acceptance_criteria' => $data['acceptance_criteria'] ?? null,
            'story_points' => $data['story_points'] ?? null,
            'priority' => ItemPriority::from($data['priority']),
            'assignee_id' => $data['assignee_id'] ?? null,
            'needs_triage' => $data['needs_triage'] ?? $workItem->needs_triage,
        ]);

        if (! empty($data['status'])) {
            $newStatus = ItemStatus::from($data['status']);
            if ($newStatus !== $workItem->status) {
                $transitions->move($workItem, $newStatus, $request->user());
            }
        }

        return redirect()
            ->route('projects.backlog.index', $project)
            ->with('status', "Updated {$workItem->key}.");
    }

    public function destroy(Project $project, WorkItem $workItem): RedirectResponse
    {
        Gate::authorize('delete', $workItem);

        $key = $workItem->key;
        $workItem->delete();

        return redirect()
            ->route('projects.backlog.index', $project)
            ->with('status', "Deleted {$key}.");
    }

    public function reorder(ReorderBacklogRequest $request, Project $project): JsonResponse
    {
        $itemIds = array_map('intval', $request->validated('item_ids'));

        $projectItemIds = $project->workItems()
            ->whereIn('id', $itemIds)
            ->pluck('id')
            ->all();

        if (count($projectItemIds) !== count($itemIds)) {
            return response()->json(['message' => 'One or more items do not belong to this project.'], 422);
        }

        DB::transaction(function () use ($project, $itemIds): void {
            foreach ($itemIds as $index => $itemId) {
                $project->workItems()
                    ->whereKey($itemId)
                    ->update(['backlog_order' => $index + 1]);
            }
        });

        return response()->json(['ok' => true]);
    }
}
