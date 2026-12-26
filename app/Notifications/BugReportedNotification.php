<?php

namespace App\Notifications;

use App\Models\BugReport;
use App\Models\WorkItem;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BugReportedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly BugReport $bugReport,
        public readonly WorkItem $workItem,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'bug_report_id' => $this->bugReport->id,
            'work_item_id' => $this->workItem->id,
            'item_key' => $this->workItem->key,
            'project_id' => $this->bugReport->project_id,
            'title' => $this->bugReport->title,
            'severity' => $this->bugReport->severity->value,
            'severity_code' => $this->bugReport->severity->code(),
            'environment' => $this->bugReport->environment->label(),
            'routing_flag' => $this->bugReport->routing_flag,
            'message' => "[{$this->bugReport->severity->code()}] {$this->workItem->key}: {$this->bugReport->title} — {$this->bugReport->routing_flag}",
        ];
    }
}
