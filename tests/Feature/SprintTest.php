<?php

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintTest extends TestCase
{
    use RefreshDatabase;

    public function test_sprint_dates_cannot_overlap(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->standard()->create();

        Sprint::factory()->create([
            'project_id' => $project->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-14',
        ]);

        $this->actingAs($pm)
            ->post(route('projects.sprints.store', $project), [
                'name' => 'Overlapping Sprint',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-24',
            ])
            ->assertSessionHasErrors('start_date');
    }

    public function test_only_one_active_sprint_per_project(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->standard()->create();

        Sprint::factory()->active()->create([
            'project_id' => $project->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-14',
        ]);

        $planned = Sprint::factory()->create([
            'project_id' => $project->id,
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-28',
        ]);

        $this->actingAs($pm)
            ->post(route('projects.sprints.start', [$project, $planned]), [
                'capacity_points' => 20,
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_starting_sprint_over_capacity_requires_note(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->standard()->create();
        $sprint = Sprint::factory()->create(['project_id' => $project->id]);
        WorkItem::factory()->create(['project_id' => $project->id, 'sprint_id' => $sprint->id, 'story_points' => 15]);

        $this->actingAs($pm)
            ->post(route('projects.sprints.start', [$project, $sprint]), [
                'capacity_points' => 10,
                'over_capacity_note' => '',
            ])
            ->assertSessionHasErrors('over_capacity_note');

        $this->assertSame(SprintStatus::Planned, $sprint->fresh()->status);
    }

    public function test_starting_sprint_over_capacity_succeeds_with_note(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->standard()->create();
        $sprint = Sprint::factory()->create(['project_id' => $project->id]);
        WorkItem::factory()->create(['project_id' => $project->id, 'sprint_id' => $sprint->id, 'story_points' => 15]);

        $this->actingAs($pm)
            ->post(route('projects.sprints.start', [$project, $sprint]), [
                'capacity_points' => 10,
                'over_capacity_note' => 'Team agreed to carry urgent fix.',
            ])
            ->assertRedirect();

        $fresh = $sprint->fresh();
        $this->assertSame(SprintStatus::Active, $fresh->status);
        $this->assertSame('Team agreed to carry urgent fix.', $fresh->over_capacity_note);
    }

    public function test_completing_sprint_routes_unfinished_items_and_locks_sprint(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->standard()->create();

        $active = Sprint::factory()->active()->create([
            'project_id' => $project->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-14',
        ]);
        $next = Sprint::factory()->create([
            'project_id' => $project->id,
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-28',
        ]);

        $done = WorkItem::factory()->done()->create(['project_id' => $project->id, 'sprint_id' => $active->id]);
        $toNext = WorkItem::factory()->inProgress()->create(['project_id' => $project->id, 'sprint_id' => $active->id]);
        $toBacklog = WorkItem::factory()->create(['project_id' => $project->id, 'sprint_id' => $active->id, 'status' => ItemStatus::Todo]);

        $this->actingAs($pm)
            ->post(route('projects.sprints.complete', [$project, $active]), [
                'destinations' => [
                    $toNext->id => (string) $next->id,
                    $toBacklog->id => 'backlog',
                ],
            ])
            ->assertRedirect();

        $this->assertSame(SprintStatus::Completed, $active->fresh()->status);
        $this->assertSame($active->id, $done->fresh()->sprint_id);
        $this->assertSame($next->id, $toNext->fresh()->sprint_id);
        $this->assertNull($toBacklog->fresh()->sprint_id);

        // Completed sprint is read-only
        $this->actingAs($pm)
            ->put(route('projects.sprints.update', [$project, $active]), [
                'name' => 'Tampered',
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-14',
            ])
            ->assertForbidden();
    }

    public function test_deleting_planned_sprint_moves_items_to_top_of_backlog(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->standard()->create();
        $existing = WorkItem::factory()->create(['project_id' => $project->id, 'sprint_id' => null, 'backlog_order' => 1]);

        $planned = Sprint::factory()->create(['project_id' => $project->id]);
        $sprintItem = WorkItem::factory()->create(['project_id' => $project->id, 'sprint_id' => $planned->id, 'backlog_order' => 9]);

        $this->actingAs($pm)
            ->delete(route('projects.sprints.destroy', [$project, $planned]))
            ->assertRedirect();

        $this->assertDatabaseMissing('sprints', ['id' => $planned->id]);
        $this->assertNull($sprintItem->fresh()->sprint_id);
        $this->assertSame(1, $sprintItem->fresh()->backlog_order);
        $this->assertSame(2, $existing->fresh()->backlog_order);
    }
}
