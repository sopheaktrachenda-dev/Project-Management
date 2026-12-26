<?php

namespace App\Models;

use App\Enums\SprintStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sprint extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'name',
        'goal',
        'start_date',
        'end_date',
        'status',
        'capacity_points',
        'over_capacity_note',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => SprintStatus::class,
            'capacity_points' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function workItems(): HasMany
    {
        return $this->hasMany(WorkItem::class)->orderBy('backlog_order')->orderBy('id');
    }

    public function isPlanned(): bool
    {
        return $this->status === SprintStatus::Planned;
    }

    public function isActive(): bool
    {
        return $this->status === SprintStatus::Active;
    }

    public function isCompleted(): bool
    {
        return $this->status === SprintStatus::Completed;
    }

    public function isReadOnly(): bool
    {
        return $this->isCompleted();
    }

    public function totalStoryPoints(): int
    {
        if ($this->relationLoaded('workItems')) {
            return (int) $this->workItems->sum('story_points');
        }

        return (int) $this->workItems()->sum('story_points');
    }
}
