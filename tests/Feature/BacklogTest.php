<?php

namespace Tests\Feature;

use App\Enums\ItemType;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BacklogTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_sequential_project_keys(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create(['key' => 'TMP', 'next_item_number' => 1]);

        $this->actingAs($pm)->post(route('projects.backlog.store', $project), [
            'type' => 'epic',
            'title' => 'First Epic',
            'priority' => 'high',
        ])->assertRedirect();

        $this->actingAs($pm)->post(route('projects.backlog.store', $project), [
            'type' => 'story',
            'title' => 'Second Story',
            'priority' => 'medium',
            'epic_id' => WorkItem::where('key', 'TMP-1')->value('id'),
        ])->assertRedirect();

        $this->assertDatabaseHas('work_items', ['key' => 'TMP-1', 'type' => ItemType::Epic->value]);
        $this->assertDatabaseHas('work_items', [
            'key' => 'TMP-2',
            'type' => ItemType::Story->value,
            'epic_id' => WorkItem::where('key', 'TMP-1')->value('id'),
        ]);
    }

    public function test_drag_and_drop_reorder_persists_order(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $a = WorkItem::factory()->create(['project_id' => $project->id, 'backlog_order' => 1]);
        $b = WorkItem::factory()->create(['project_id' => $project->id, 'backlog_order' => 2]);
        $c = WorkItem::factory()->create(['project_id' => $project->id, 'backlog_order' => 3]);

        $this->actingAs($pm)
            ->patchJson(route('projects.backlog.reorder', $project), [
                'item_ids' => [$c->id, $a->id, $b->id],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(1, $c->fresh()->backlog_order);
        $this->assertSame(2, $a->fresh()->backlog_order);
        $this->assertSame(3, $b->fresh()->backlog_order);
    }

    public function test_reorder_rejects_items_from_other_projects(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create();
        $other = Project::factory()->create();
        $mine = WorkItem::factory()->create(['project_id' => $project->id]);
        $foreign = WorkItem::factory()->create(['project_id' => $other->id]);

        $this->actingAs($pm)
            ->patchJson(route('projects.backlog.reorder', $project), [
                'item_ids' => [$mine->id, $foreign->id],
            ])
            ->assertStatus(422);
    }

    public function test_backlog_page_renders_items_with_epic_and_assignee(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create(['name' => 'Devon Tester']);
        $project = Project::factory()->create(['key' => 'BLG']);
        $epic = WorkItem::factory()->epic()->create(['project_id' => $project->id, 'key' => 'BLG-1']);
        WorkItem::factory()->create([
            'project_id' => $project->id,
            'key' => 'BLG-2',
            'epic_id' => $epic->id,
            'assignee_id' => $dev->id,
            'title' => 'Implement backlog drag',
        ]);

        $this->actingAs($pm)
            ->get(route('projects.backlog.index', $project))
            ->assertOk()
            ->assertSee('BLG-2')
            ->assertSee('Implement backlog drag')
            ->assertSee('Devon Tester');
    }
}
