<?php

namespace App\Services;

use App\Enums\BugSeverity;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Notifications\BugReportedNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class BugRoutingService
{
    public function __construct(
        private readonly ItemKeyGenerator $keyGenerator,
        private readonly SprintService $sprintService,
    ) {}

    /**
     * Resolve who will receive a notification for a bug report before or during save.
     *
     * @return Collection<int, User>
     */
    public function recipientsFor(
        Project $project,
        BugSeverity $severity,
        ?WorkItem $relatedItem = null,
    ): Collection {
        if (in_array($severity, [BugSeverity::S3, BugSeverity::S4], true)) {
            return collect();
        }

        $recipients = User::query()
            ->whereIn('role', [UserRole::ProjectManager->value, UserRole::ProductOwner->value])
            ->get();

        if ($severity === BugSeverity::S1 && $relatedItem !== null) {
            $developer = $relatedItem->assignee;
            if ($developer !== null) {
                $recipients->push($developer);
            }
        }

        return $recipients->unique('id')->values();
    }

    public function report(Project $project, array $attributes, User $reporter): BugReport
    {
        $severity = $attributes['severity'] instanceof BugSeverity
            ? $attributes['severity']
            : BugSeverity::from($attributes['severity']);

        $relatedItem = null;
        if (! empty($attributes['related_item_id'])) {
            $relatedItem = $project->workItems()
                ->with('assignee')
                ->find($attributes['related_item_id']);
        }

        $result = DB::transaction(function () use ($project, $attributes, $reporter, $severity, $relatedItem): array {
            $activeSprint = $project->supportsSprints()
                ? $project->activeSprint()->first()
                : null;

            $sprintId = null;
            $needsTriage = false;
            $routingFlag = null;
            $placeAtTop = false;

            if ($severity === BugSeverity::S1) {
                if ($activeSprint !== null) {
                    $sprintId = $activeSprint->id;
                    $routingFlag = 'Added to active sprint: '.$activeSprint->name;
                } else {
                    $placeAtTop = true;
                    $routingFlag = 'No active sprint — placed at top of backlog';
                }
            } elseif ($severity === BugSeverity::S2) {
                $placeAtTop = true;
                $routingFlag = 'plan within 1 working day';
            } else {
                $placeAtTop = true;
                $needsTriage = true;
                $routingFlag = 'Needs triage';
            }

            $key = $this->keyGenerator->nextForProject($project);
            $nextOrder = ((int) $project->workItems()->whereNull('sprint_id')->max('backlog_order')) + 1;

            $workItem = WorkItem::create([
                'project_id' => $project->id,
                'key' => $key,
                'sprint_id' => $sprintId,
                'type' => ItemType::Bug,
                'title' => $attributes['title'],
                'description' => "Environment: {$attributes['environment']}\n\nSteps to reproduce:\n{$attributes['steps']}\n\nExpected:\n{$attributes['expected_result']}\n\nActual:\n{$attributes['actual_result']}",
                'priority' => $severity->priority(),
                'assignee_id' => $severity === BugSeverity::S1 ? $relatedItem?->assignee_id : null,
                'reporter_id' => $reporter->id,
                'status' => ItemStatus::Todo,
                'backlog_order' => $nextOrder,
                'needs_triage' => $needsTriage,
                'status_changed_at' => now(),
            ]);

            if ($placeAtTop) {
                $this->sprintService->placeItemsAtTopOfBacklog($project, collect([$workItem]));
                $workItem->refresh();
            }

            $bugReport = BugReport::create([
                'project_id' => $project->id,
                'work_item_id' => $workItem->id,
                'related_item_id' => $relatedItem?->id,
                'reported_by' => $reporter->id,
                'title' => $attributes['title'],
                'severity' => $severity,
                'environment' => $attributes['environment'],
                'steps' => $attributes['steps'],
                'expected_result' => $attributes['expected_result'],
                'actual_result' => $attributes['actual_result'],
                'routing_flag' => $routingFlag,
            ]);

            return [$bugReport, $workItem];
        });

        /** @var BugReport $bugReport */
        /** @var WorkItem $workItem */
        [$bugReport, $workItem] = $result;

        $recipients = $this->recipientsFor($project, $severity, $relatedItem);
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new BugReportedNotification($bugReport, $workItem));
        }

        return $bugReport->load(['workItem', 'relatedItem.assignee', 'reporter']);
    }
}
