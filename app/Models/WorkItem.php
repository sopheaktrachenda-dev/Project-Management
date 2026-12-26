<?php

namespace App\Models;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Services\WorkingDaysCalculator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WorkItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'key',
        'epic_id',
        'sprint_id',
        'type',
        'title',
        'description',
        'acceptance_criteria',
        'story_points',
        'priority',
        'assignee_id',
        'reporter_id',
        'status',
        'backlog_order',
        'needs_triage',
        'is_blocked',
        'blocked_reason',
        'blocked_owner_id',
        'blocked_at',
        'status_changed_at',
        'started_at',
        'done_at',
        'reopened_count',
    ];

    protected function casts(): array
    {
        return [
            'type' => ItemType::class,
            'priority' => ItemPriority::class,
            'status' => ItemStatus::class,
            'story_points' => 'integer',
            'backlog_order' => 'integer',
            'needs_triage' => 'boolean',
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'started_at' => 'datetime',
            'done_at' => 'datetime',
            'reopened_count' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function epic(): BelongsTo
    {
        return $this->belongsTo(self::class, 'epic_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'epic_id');
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function blockedOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_owner_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ItemStatusHistory::class)->orderByDesc('moved_at')->orderByDesc('id');
    }

    public function bugReport(): HasOne
    {
        return $this->hasOne(BugReport::class, 'work_item_id');
    }

    public function relatedBugReports(): HasMany
    {
        return $this->hasMany(BugReport::class, 'related_item_id');
    }

    public function ageInWorkingDays(): int
    {
        $since = $this->status_changed_at ?? $this->created_at ?? now();

        return app(WorkingDaysCalculator::class)->between($since, now());
    }

    public function blockedWorkingDays(): int
    {
        if (! $this->is_blocked || $this->blocked_at === null) {
            return 0;
        }

        return app(WorkingDaysCalculator::class)->between($this->blocked_at, now());
    }
}
