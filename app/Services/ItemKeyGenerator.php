<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\DB;

class ItemKeyGenerator
{
    public function nextForProject(Project $project): string
    {
        return DB::transaction(function () use ($project): string {
            $locked = Project::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();
            $number = $locked->next_item_number;
            $locked->increment('next_item_number');

            $project->next_item_number = $number + 1;

            return strtoupper($locked->key).'-'.$number;
        });
    }
}
