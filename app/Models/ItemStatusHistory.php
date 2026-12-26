<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemStatusHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_item_id',
        'changed_by',
        'from_status',
        'to_status',
        'moved_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => ItemStatus::class,
            'to_status' => ItemStatus::class,
            'moved_at' => 'datetime',
        ];
    }

    public function workItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
