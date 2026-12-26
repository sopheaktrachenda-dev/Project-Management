<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardColumn extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'status',
        'wip_limit',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'wip_limit' => 'integer',
            'position' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isOverWip(int $count): bool
    {
        return $this->wip_limit !== null && $count > $this->wip_limit;
    }
}
