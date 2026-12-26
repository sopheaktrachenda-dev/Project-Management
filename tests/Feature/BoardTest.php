<?php

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_moving_card_saves_status_history(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $item = WorkItem::factory()->create(['project_id' => $project->id, 'status' => ItemStatus::Todo]);

        $this->actingAs($pm)
            ->patchJson(route('projects.items.move', [$project, $item]), ['status' => 'in_progress'])
            ->assertOk();

        $this->assertDatabaseHas('item_status_histories', [
            'work_item_id' => $item->id,
            'changed_by' => $pm->id,
            'from_status' => 'todo',
            'to_status' => 'in_progress',
        ]);
    }

    public function test_first_move_to_in_progress_sets_started_at_once(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $item = WorkItem::factory()->create(['project_id' => $project->id, 'status' => ItemStatus::Todo]);

        Carbon::setTestNow('2026-12-21 10:00:00');
        $this->actingAs($pm)
            ->patchJson(route('projects.items.move', [$project, $item]), ['status' => 'in_progress'])
            ->assertOk();

        $firstStarted = $item->fresh()->started_at;
        $this->assertNotNull($firstStarted);

        Carbon::setTestNow('2026-12-23 14:00:00');
        $this->actingAs($pm)
            ->patchJson(route('projects.items.move', [$project, $item]), ['status' => 'review'])
            ->assertOk();
        $this->actingAs($pm)
            ->patchJson(route('projects.items.move', [$project, $item]), ['status' => 'in_progress'])
            ->assertOk();

        $this->assertTrue($firstStarted->equalTo($item->fresh()->started_at));
        Carbon::setTestNow();
    }

    public function test_move_to_done_sets_done_at(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $item = WorkItem::factory()->inProgress()->create(['project_id' => $project->id]);

        $this->actingAs($pm)
            ->patchJson(route('projects.items.move', [$project, $item]), ['status' => 'done'])
            ->assertOk();

        $this->assertNotNull($item->fresh()->done_at);
    }

    public function test_moving_out_of_done_clears_done_at_and_increments_reopened_count(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $item = WorkItem::factory()->done()->create(['project_id' => $project->id, 'reopened_count' => 0]);

        $this->actingAs($pm)
            ->patchJson(route('projects.items.move', [$project, $item]), ['status' => 'in_progress'])
            ->assertOk();

        $fresh = $item->fresh();
        $this->assertNull($fresh->done_at);
        $this->assertSame(1, $fresh->reopened_count);
    }

    public function test_block_and_unblock_card(): void
    {
        $pm = User::factory()->pm()->create();
        $owner = User::factory()->developer()->create();
        $project = Project::factory()->create();
        $item = WorkItem::factory()->inProgress()->create(['project_id' => $project->id]);

        $this->actingAs($pm)->post(route('projects.items.block', [$project, $item]), [
            'blocked_reason' => 'Waiting for API keys',
            'blocked_owner_id' => $owner->id,
        ])->assertRedirect();

        $fresh = $item->fresh();
        $this->assertTrue($fresh->is_blocked);
        $this->assertSame('Waiting for API keys', $fresh->blocked_reason);
        $this->assertSame($owner->id, $fresh->blocked_owner_id);

        $this->actingAs($pm)->post(route('projects.items.unblock', [$project, $item]))->assertRedirect();
        $this->assertFalse($item->fresh()->is_blocked);
        $this->assertNull($item->fresh()->blocked_reason);
    }

    public function test_board_highlights_column_over_wip_limit(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $project->boardColumns()->where('status', 'in_progress')->update(['wip_limit' => 2]);

        WorkItem::factory()->count(3)->inProgress()->create(['project_id' => $project->id]);

        $this->actingAs($pm)
            ->get(route('projects.board.index', $project))
            ->assertOk()
            ->assertSee('wip-exceeded', false)
            ->assertSee('3 / 2');
    }
}
