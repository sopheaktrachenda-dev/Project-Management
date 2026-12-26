<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\WorkItem;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SprintService
{
    public function hasDateOverlap(
        Project $project,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?Sprint $ignore = null,
    ): bool {
        $query = $project->sprints()
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString());

        if ($ignore !== null) {
            $query->whereKeyNot($ignore->getKey());
        }

        return $query->exists();
    }

    public function create(Project $project, array $attributes): Sprint
    {
        $this->ensureSupportsSprints($project);

        $start = Carbon::parse($attributes['start_date']);
        $end = Carbon::parse($attributes['end_date']);

        if ($this->hasDateOverlap($project, $start, $end)) {
            throw ValidationException::withMessages([
                'start_date' => 'Sprint dates overlap with an existing sprint in this project.',
            ]);
        }

        return $project->sprints()->create([
            'name' => $attributes['name'],
            'goal' => $attributes['goal'] ?? null,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'status' => SprintStatus::Planned,
        ]);
    }

    public function update(Sprint $sprint, array $attributes): Sprint
    {
        $this->ensureNotCompleted($sprint);

        $start = Carbon::parse($attributes['start_date']);
        $end = Carbon::parse($attributes['end_date']);

        if ($this->hasDateOverlap($sprint->project, $start, $end, $sprint)) {
            throw ValidationException::withMessages([
                'start_date' => 'Sprint dates overlap with an existing sprint in this project.',
            ]);
        }

        $sprint->update([
            'name' => $attributes['name'],
            'goal' => $attributes['goal'] ?? null,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
        ]);

        return $sprint->fresh();
    }

    public function addItem(Sprint $sprint, WorkItem $item): WorkItem
    {
        $this->ensureNotCompleted($sprint);

        if ($item->project_id !== $sprint->project_id) {
            throw ValidationException::withMessages([
                'work_item_id' => 'Work item does not belong to this project.',
            ]);
        }

        $item->update(['sprint_id' => $sprint->id]);

        return $item->fresh();
    }

    public function removeItem(Sprint $sprint, WorkItem $item): WorkItem
    {
        $this->ensureNotCompleted($sprint);

        if ($item->sprint_id === $sprint->id) {
            $item->update(['sprint_id' => null]);
        }

        return $item->fresh();
    }

    /**
     * @return array{total_points: int, capacity_points: int|null, over_capacity: bool, unassigned_items: Collection<int, WorkItem>, has_goal: bool}
     */
    public function startChecklist(Sprint $sprint, ?int $capacityPoints = null): array
    {
        $items = $sprint->workItems()->with('assignee')->get();
        $totalPoints = (int) $items->sum('story_points');
        $unassigned = $items->whereNull('assignee_id')->values();
        $effectiveCapacity = $capacityPoints ?? $sprint->capacity_points;

        return [
            'total_points' => $totalPoints,
            'capacity_points' => $effectiveCapacity,
            'over_capacity' => $effectiveCapacity !== null && $totalPoints > $effectiveCapacity,
            'unassigned_items' => $unassigned,
            'has_goal' => filled($sprint->goal),
        ];
    }

    public function start(Sprint $sprint, int $capacityPoints, ?string $overCapacityNote = null): Sprint
    {
        $this->ensureSupportsSprints($sprint->project);

        if (! $sprint->isPlanned()) {
            throw ValidationException::withMessages([
                'status' => 'Only a planned sprint can be started.',
            ]);
        }

        $hasActive = $sprint->project->sprints()
            ->where('status', SprintStatus::Active->value)
            ->whereKeyNot($sprint->getKey())
            ->exists();

        if ($hasActive) {
            throw ValidationException::withMessages([
                'status' => 'Another sprint is already active in this project. Complete it before starting a new one.',
            ]);
        }

        $totalPoints = $sprint->totalStoryPoints();
        if ($totalPoints > $capacityPoints && blank($overCapacityNote)) {
            throw ValidationException::withMessages([
                'over_capacity_note' => 'A note is required when sprint story points exceed capacity.',
            ]);
        }

        $sprint->update([
            'status' => SprintStatus::Active,
            'capacity_points' => $capacityPoints,
            'over_capacity_note' => filled($overCapacityNote) ? trim((string) $overCapacityNote) : null,
            'started_at' => now(),
        ]);

        return $sprint->fresh();
    }

    /**
     * @param  array<int|string, int|string|null>  $destinations  Map of work_item_id => planned sprint ID or 'backlog'/null
     */
    public function complete(Sprint $sprint, array $destinations = []): Sprint
    {
        if (! $sprint->isActive()) {
            throw ValidationException::withMessages([
                'status' => 'Only an active sprint can be completed.',
            ]);
        }

        return DB::transaction(function () use ($sprint, $destinations): Sprint {
            $unfinished = $sprint->workItems()
                ->where('status', '!=', ItemStatus::Done->value)
                ->get();

            $plannedSprintIds = $sprint->project->sprints()
                ->where('status', SprintStatus::Planned->value)
                ->pluck('id')
                ->all();

            $backlogMoves = [];

            foreach ($unfinished as $item) {
                $choice = $destinations[$item->id] ?? 'backlog';

                if ($choice === null || $choice === '' || $choice === 'backlog') {
                    $backlogMoves[] = $item;
                } else {
                    $targetId = (int) $choice;
                    if (! in_array($targetId, $plannedSprintIds, true)) {
                        throw ValidationException::withMessages([
                            "destinations.{$item->id}" => 'Selected destination must be a planned sprint in the same project or the backlog.',
                        ]);
                    }
                    $item->update(['sprint_id' => $targetId]);
                }
            }

            if ($backlogMoves !== []) {
                $this->placeItemsAtTopOfBacklog($sprint->project, collect($backlogMoves));
            }

            $sprint->update([
                'status' => SprintStatus::Completed,
                'completed_at' => now(),
            ]);

            return $sprint->fresh();
        });
    }

    public function deletePlanned(Sprint $sprint): void
    {
        if (! $sprint->isPlanned()) {
            throw ValidationException::withMessages([
                'status' => 'Only planned sprints can be deleted.',
            ]);
        }

        DB::transaction(function () use ($sprint): void {
            $items = $sprint->workItems()->orderBy('backlog_order')->orderBy('id')->get();

            if ($items->isNotEmpty()) {
                $this->placeItemsAtTopOfBacklog($sprint->project, $items);
            }

            $sprint->delete();
        });
    }

    /**
     * @param  Collection<int, WorkItem>  $items
     */
    public function placeItemsAtTopOfBacklog(Project $project, Collection $items): void
    {
        $movedIds = $items->pluck('id')->all();

        $existing = $project->workItems()
            ->whereNull('sprint_id')
            ->whereNotIn('id', $movedIds)
            ->orderBy('backlog_order')
            ->orderBy('id')
            ->get();

        $position = 1;
        foreach ($items as $item) {
            $item->update([
                'sprint_id' => null,
                'backlog_order' => $position++,
            ]);
        }

        foreach ($existing as $item) {
            if ($item->backlog_order !== $position) {
                $item->update(['backlog_order' => $position]);
            }
            $position++;
        }
    }

    private function ensureSupportsSprints(Project $project): void
    {
        if (! $project->supportsSprints()) {
            throw ValidationException::withMessages([
                'project' => 'Lite projects do not use sprints.',
            ]);
        }
    }

    private function ensureNotCompleted(Sprint $sprint): void
    {
        if ($sprint->isReadOnly()) {
            throw ValidationException::withMessages([
                'status' => 'Completed sprints are read-only.',
            ]);
        }
    }
}
