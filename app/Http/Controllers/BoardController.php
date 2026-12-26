<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Http\Requests\BlockWorkItemRequest;
use App\Http\Requests\MoveWorkItemRequest;
use App\Http\Requests\UpdateWipLimitsRequest;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Services\BoardTransitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $activeSprint = $project->supportsSprints()
            ? $project->activeSprint()->first()
            : null;

        $columns = $project->boardColumns()->get()->keyBy(fn ($col) => $col->status->value);

        foreach (ItemStatus::ordered() as $status) {
            if (! $columns->has($status->value)) {
                $columns->put(
                    $status->value,
                    $project->boardColumns()->create([
                        'status' => $status,
                        'wip_limit' => $status === ItemStatus::InProgress ? 3 : null,
                        'position' => $status->position(),
                    ]),
                );
            }
        }

        $itemsQuery = $project->workItems()
            ->with(['epic', 'assignee', 'blockedOwner', 'sprint'])
            ->orderBy('backlog_order')
            ->orderBy('id');

        if ($activeSprint !== null) {
            $itemsQuery->where('sprint_id', $activeSprint->id);
        }

        $itemsByStatus = $itemsQuery->get()->groupBy(fn (WorkItem $item) => $item->status->value);
        $members = $project->members()->orderBy('name')->get();

        return view('board.index', [
            'project' => $project,
            'activeSprint' => $activeSprint,
            'statuses' => ItemStatus::ordered(),
            'columns' => $columns,
            'itemsByStatus' => $itemsByStatus,
            'members' => $members,
        ]);
    }

    public function move(
        MoveWorkItemRequest $request,
        Project $project,
        WorkItem $workItem,
        BoardTransitionService $transitions,
    ): JsonResponse|RedirectResponse {
        $status = ItemStatus::from($request->validated('status'));
        $updated = $transitions->move($workItem, $status, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $updated->id,
                'status' => $updated->status->value,
                'started_at' => $updated->started_at?->toIso8601String(),
                'done_at' => $updated->done_at?->toIso8601String(),
                'reopened_count' => $updated->reopened_count,
                'age_working_days' => $updated->ageInWorkingDays(),
            ]);
        }

        return redirect()
            ->route('projects.board.index', $project)
            ->with('status', "Moved {$updated->key} to {$updated->status->label()}.");
    }

    public function block(
        BlockWorkItemRequest $request,
        Project $project,
        WorkItem $workItem,
        BoardTransitionService $transitions,
    ): RedirectResponse {
        $owner = User::findOrFail($request->validated('blocked_owner_id'));
        $transitions->block($workItem, $request->validated('blocked_reason'), $owner);

        return redirect()
            ->route('projects.board.index', $project)
            ->with('status', "{$workItem->key} marked as blocked.");
    }

    public function unblock(
        Project $project,
        WorkItem $workItem,
        BoardTransitionService $transitions,
    ): RedirectResponse {
        Gate::authorize('update', $workItem);
        $transitions->unblock($workItem);

        return redirect()
            ->route('projects.board.index', $project)
            ->with('status', "{$workItem->key} unblocked.");
    }

    public function updateWipLimits(UpdateWipLimitsRequest $request, Project $project): RedirectResponse
    {
        $limits = $request->validated('wip_limits');

        foreach (ItemStatus::ordered() as $status) {
            $value = $limits[$status->value] ?? null;
            $project->boardColumns()->updateOrCreate(
                ['status' => $status->value],
                [
                    'wip_limit' => $value !== null && $value !== '' ? (int) $value : null,
                    'position' => $status->position(),
                ],
            );
        }

        return redirect()
            ->route('projects.board.index', $project)
            ->with('status', 'WIP limits updated.');
    }
}
