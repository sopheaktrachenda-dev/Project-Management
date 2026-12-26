<?php

namespace App\Services;

use App\Enums\BugSeverity;
use App\Enums\ItemStatus;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\WorkItem;
use Illuminate\Support\Collection;

class AttentionFeedService
{
    public function __construct(
        private readonly WorkingDaysCalculator $workingDays,
    ) {}

    /**
     * @return array{
     *     blocked_items: Collection<int, array{item: WorkItem, days_blocked: int}>,
     *     wip_exceeded: Collection<int, array{status: ItemStatus, count: int, limit: int}>,
     *     open_s1_bugs: Collection<int, BugReport>,
     *     total_count: int
     * }
     */
    public function forProject(Project $project): array
    {
        $now = now();

        $blockedItems = $project->workItems()
            ->with(['blockedOwner', 'assignee'])
            ->where('is_blocked', true)
            ->whereNotNull('blocked_at')
            ->get()
            ->map(function (WorkItem $item) use ($now): array {
                return [
                    'item' => $item,
                    'days_blocked' => $this->workingDays->between($item->blocked_at, $now),
                ];
            })
            ->filter(fn (array $entry): bool => $entry['days_blocked'] > 3)
            ->sortByDesc('days_blocked')
            ->values();

        $activeSprintId = $project->supportsSprints()
            ? $project->activeSprint()->value('id')
            : null;

        $statusCounts = $project->workItems()
            ->when(
                $activeSprintId !== null,
                fn ($query) => $query->where('sprint_id', $activeSprintId),
            )
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $wipExceeded = $project->boardColumns()
            ->whereNotNull('wip_limit')
            ->get()
            ->map(function ($column) use ($statusCounts): ?array {
                $count = (int) ($statusCounts[$column->status->value] ?? 0);
                if (! $column->isOverWip($count)) {
                    return null;
                }

                return [
                    'status' => $column->status,
                    'count' => $count,
                    'limit' => (int) $column->wip_limit,
                ];
            })
            ->filter()
            ->values();

        $openS1Bugs = $project->bugReports()
            ->with(['workItem.assignee', 'relatedItem', 'reporter'])
            ->where('severity', BugSeverity::S1->value)
            ->where(function ($query): void {
                $query->whereNull('work_item_id')
                    ->orWhereHas('workItem', fn ($itemQuery) => $itemQuery->where('status', '!=', ItemStatus::Done->value));
            })
            ->latest()
            ->get();

        return [
            'blocked_items' => $blockedItems,
            'wip_exceeded' => $wipExceeded,
            'open_s1_bugs' => $openS1Bugs,
            'total_count' => $blockedItems->count() + $wipExceeded->count() + $openS1Bugs->count(),
        ];
    }
}
