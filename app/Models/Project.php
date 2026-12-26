<?php

namespace App\Models;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Enums\SprintStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'objective',
        'team_size',
        'duration_weeks',
        'has_external_customer',
        'has_contract',
        'criticality',
        'suggested_profile',
        'profile',
        'status',
        'next_item_number',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'team_size' => 'integer',
            'duration_weeks' => 'integer',
            'has_external_customer' => 'boolean',
            'has_contract' => 'boolean',
            'criticality' => Criticality::class,
            'suggested_profile' => ProjectProfile::class,
            'profile' => ProjectProfile::class,
            'status' => ProjectStatus::class,
            'next_item_number' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function boardColumns(): HasMany
    {
        return $this->hasMany(BoardColumn::class)->orderBy('position');
    }

    public function sprints(): HasMany
    {
        return $this->hasMany(Sprint::class)->orderBy('start_date');
    }

    public function activeSprint(): HasOne
    {
        return $this->hasOne(Sprint::class)->where('status', SprintStatus::Active->value);
    }

    public function workItems(): HasMany
    {
        return $this->hasMany(WorkItem::class);
    }

    public function bugReports(): HasMany
    {
        return $this->hasMany(BugReport::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->role->isRestrictedToAssignedProjects()) {
            return $query;
        }

        return $query->whereHas('members', function (Builder $memberQuery) use ($user): void {
            $memberQuery->where('users.id', $user->id);
        });
    }

    public function supportsSprints(): bool
    {
        return $this->profile->supportsSprints();
    }

    public function isDraft(): bool
    {
        return $this->status === ProjectStatus::Draft;
    }

    public function isActive(): bool
    {
        return $this->status === ProjectStatus::Active;
    }
}
