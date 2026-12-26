<?php

namespace Tests\Feature;

use App\Enums\BugSeverity;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Models\WorkItem;
use App\Notifications\BugReportedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BugRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_s1_bug_joins_active_sprint_and_notifies_pm_po_and_item_dev(): void
    {
        Notification::fake();

        $pm = User::factory()->pm()->create();
        $po = User::factory()->po()->create();
        $dev = User::factory()->developer()->create();
        $qa = User::factory()->qa()->create();

        $project = Project::factory()->standard()->create();
        $project->members()->attach([$pm->id, $po->id, $dev->id, $qa->id]);
        $activeSprint = Sprint::factory()->active()->create(['project_id' => $project->id]);
        $related = WorkItem::factory()->create(['project_id' => $project->id, 'assignee_id' => $dev->id]);

        $this->actingAs($qa)->post(route('projects.bugs.store', $project), [
            'title' => 'Payment crashes on submit',
            'severity' => BugSeverity::S1->value,
            'environment' => 'production',
            'steps' => 'Submit payment form',
            'expected_result' => 'Charges card',
            'actual_result' => '500 error',
            'related_item_id' => $related->id,
        ])->assertRedirect();

        $bugItem = WorkItem::where('title', 'Payment crashes on submit')->firstOrFail();
        $this->assertSame($activeSprint->id, $bugItem->sprint_id);

        Notification::assertSentTo($pm, BugReportedNotification::class);
        Notification::assertSentTo($po, BugReportedNotification::class);
        Notification::assertSentTo($dev, BugReportedNotification::class);
    }

    public function test_s2_bug_flags_plan_within_one_working_day_and_notifies_pm_and_po(): void
    {
        Notification::fake();

        $pm = User::factory()->pm()->create();
        $po = User::factory()->po()->create();
        $dev = User::factory()->developer()->create();
        $qa = User::factory()->qa()->create();

        $project = Project::factory()->standard()->create();
        $project->members()->attach([$pm->id, $po->id, $dev->id, $qa->id]);
        $related = WorkItem::factory()->create(['project_id' => $project->id, 'assignee_id' => $dev->id]);

        $this->actingAs($qa)->post(route('projects.bugs.store', $project), [
            'title' => 'CSV export misses last row',
            'severity' => BugSeverity::S2->value,
            'environment' => 'staging',
            'steps' => 'Export CSV',
            'expected_result' => 'All rows included',
            'actual_result' => 'Last row dropped',
            'related_item_id' => $related->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('bug_reports', [
            'title' => 'CSV export misses last row',
            'routing_flag' => 'plan within 1 working day',
        ]);

        Notification::assertSentTo($pm, BugReportedNotification::class);
        Notification::assertSentTo($po, BugReportedNotification::class);
        Notification::assertNotSentTo($dev, BugReportedNotification::class);
    }

    public function test_s3_and_s4_bugs_go_to_top_of_backlog_labeled_needs_triage(): void
    {
        Notification::fake();

        $pm = User::factory()->pm()->create();
        $qa = User::factory()->qa()->create();
        $project = Project::factory()->standard()->create();
        $project->members()->attach([$pm->id, $qa->id]);
        $existing = WorkItem::factory()->create(['project_id' => $project->id, 'sprint_id' => null, 'backlog_order' => 1]);

        $this->actingAs($qa)->post(route('projects.bugs.store', $project), [
            'title' => 'Minor padding shift',
            'severity' => BugSeverity::S4->value,
            'environment' => 'user_testing',
            'steps' => 'Open footer',
            'expected_result' => 'Aligned',
            'actual_result' => 'Off by 2px',
        ])->assertRedirect();

        $bugItem = WorkItem::where('title', 'Minor padding shift')->firstOrFail();
        $this->assertNull($bugItem->sprint_id);
        $this->assertTrue($bugItem->needs_triage);
        $this->assertSame(1, $bugItem->backlog_order);
        $this->assertSame(2, $existing->fresh()->backlog_order);

        Notification::assertNothingSent();
    }

    public function test_bug_create_form_shows_who_will_be_notified_before_saving(): void
    {
        $pm = User::factory()->pm()->create(['name' => 'Priya PM']);
        $po = User::factory()->po()->create(['name' => 'Omar PO']);
        $qa = User::factory()->qa()->create();
        $project = Project::factory()->standard()->create();
        $project->members()->attach([$pm->id, $po->id, $qa->id]);

        $this->actingAs($qa)
            ->get(route('projects.bugs.create', $project))
            ->assertOk()
            ->assertSee('Who will be notified before saving')
            ->assertSee('Priya PM')
            ->assertSee('Omar PO');
    }
}
