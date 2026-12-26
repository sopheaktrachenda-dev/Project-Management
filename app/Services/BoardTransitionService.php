<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Models\ItemStatusHistory;
use App\Models\User;
use App\Models\WorkItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class BoardTransitionService
{
    public function move(
        WorkItem $item,
        ItemStatus $toStatus,
        ?User $actor = null,
        ?CarbonInterface $at = null,
    ): WorkItem {
        $timestamp = $at ? $at->copy() : now();
        $fromStatus = $item->status;

        if ($fromStatus === $toStatus) {
            return $item;
        }

        return DB::transaction(function () use ($item, $fromStatus, $toStatus, $actor, $timestamp): WorkItem {
            $updates = [
                'status' => $toStatus,
                'status_changed_at' => $timestamp,
            ];

            if ($toStatus === ItemStatus::InProgress && $item->started_at === null) {
                $updates['started_at'] = $timestamp;
            }

            if ($toStatus === ItemStatus::Done) {
                $updates['done_at'] = $timestamp;
            } elseif ($fromStatus === ItemStatus::Done && $toStatus !== ItemStatus::Done) {
                $updates['done_at'] = null;
                $updates['reopened_count'] = $item->reopened_count + 1;
            }

            $item->update($updates);

            ItemStatusHistory::create([
                'work_item_id' => $item->id,
                'changed_by' => $actor?->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'moved_at' => $timestamp,
            ]);

            return $item->fresh();
        });
    }

    public function block(
        WorkItem $item,
        string $reason,
        ?User $owner = null,
        ?CarbonInterface $at = null,
    ): WorkItem {
        $item->update([
            'is_blocked' => true,
            'blocked_reason' => trim($reason),
            'blocked_owner_id' => $owner?->id,
            'blocked_at' => $at ? $at->copy() : now(),
        ]);

        return $item->fresh();
    }

    public function unblock(WorkItem $item): WorkItem
    {
        $item->update([
            'is_blocked' => false,
            'blocked_reason' => null,
            'blocked_owner_id' => null,
            'blocked_at' => null,
        ]);

        return $item->fresh();
    }
}
