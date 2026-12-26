<?php

namespace App\Models;

use App\Enums\BugEnvironment;
use App\Enums\BugSeverity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BugReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'work_item_id',
        'related_item_id',
        'reported_by',
        'title',
        'severity',
        'environment',
        'steps',
        'expected_result',
        'actual_result',
        'routing_flag',
    ];

    protected function casts(): array
    {
        return [
            'severity' => BugSeverity::class,
            'environment' => BugEnvironment::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function workItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class, 'work_item_id');
    }

    public function relatedItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class, 'related_item_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
