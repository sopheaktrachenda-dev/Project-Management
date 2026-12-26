<?php

namespace Tests\Feature;

use App\Enums\BugSeverity;
use App\Enums\ItemStatus;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttentionFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_blocked_over_3_working_days_wip_exceeded_and_open_s1_bug(): void
    {
        Carbon::setTestNow('2026-12-23 12:00:00'); // Wednesday

        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $project->boardColumns()->where('status', 'in_progress')->update(['wip_limit' => 1]);

        WorkItem::factory()->inProgress()->create([
            'project_id' => $project->id,
            'title' => 'Long blocked task',
            'is_blocked' => true,
            'blocked_reason' => 'Vendor outage',
            'blocked_owner_id' => $pm->id,
            'blocked_at' => Carbon::parse('2026-12-16 12:00:00'), // 5 working days ago
        ]);

        $s1Item = WorkItem::factory()->inProgress()->create([
            'project_id' => $project->id,
            'title' => 'Open critical bug item',
        ]);

        BugReport::factory()->create([
            'project_id' => $project->id,
            'work_item_id' => $s1Item->id,
            'severity' => BugSeverity::S1,
            'title' => 'Critical login outage',
        ]);

        $this->actingAs($pm)
            ->get(route('projects.attention.index', $project))
            ->assertOk()
            ->assertSee('Long blocked task')
            ->assertSee('Critical login outage')
            ->assertSee('In progress')
            ->assertSee('3 active warnings');

        Carbon::setTestNow();
    }

    public function test_excludes_short_blocks_and_closed_s1_bugs(): void
    {
        Carbon::setTestNow('2026-12-23 12:00:00'); // Wednesday

        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $project->boardColumns()->update(['wip_limit' => null]);

        WorkItem::factory()->create([
            'project_id' => $project->id,
            'title' => 'Freshly blocked task',
            'is_blocked' => true,
            'blocked_reason' => 'Quick question',
            'blocked_owner_id' => $pm->id,
            'blocked_at' => Carbon::parse('2026-12-21 12:00:00'), // 2 working days ago
        ]);

        $closedBugItem = WorkItem::factory()->create([
            'project_id' => $project->id,
            'status' => ItemStatus::Done,
        ]);

        BugReport::factory()->create([
            'project_id' => $project->id,
            'work_item_id' => $closedBugItem->id,
            'severity' => BugSeverity::S1,
            'title' => 'Resolved critical bug',
        ]);

        $this->actingAs($pm)
            ->get(route('projects.attention.index', $project))
            ->assertOk()
            ->assertSee('0 active warnings')
            ->assertDontSee('Freshly blocked task')
            ->assertDontSee('Resolved critical bug');

        Carbon::setTestNow();
    }
}
