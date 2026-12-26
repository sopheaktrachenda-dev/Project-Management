<?php

namespace Tests\Feature;

use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_project_starts_as_draft_with_suggested_profile(): void
    {
        $pm = User::factory()->pm()->create();

        $this->actingAs($pm)->post(route('projects.store'), [
            'key' => 'ext',
            'name' => 'Client Contract Project',
            'team_size' => 2,
            'duration_weeks' => 4,
            'has_external_customer' => '1',
            'criticality' => 'low',
        ])->assertRedirect();

        $project = Project::where('key', 'EXT')->firstOrFail();

        $this->assertSame(ProjectStatus::Draft, $project->status);
        $this->assertSame(ProjectProfile::Formal, $project->suggested_profile);
        $this->assertSame(ProjectProfile::Formal, $project->profile);
    }

    public function test_pm_can_override_suggested_profile_and_activate_project(): void
    {
        $pm = User::factory()->pm()->create();

        $this->actingAs($pm)->post(route('projects.store'), [
            'key' => 'OVR',
            'name' => 'Override Demo',
            'team_size' => 2,
            'duration_weeks' => 4,
            'has_external_customer' => '0',
            'has_contract' => '0',
            'criticality' => 'low',
            'profile' => 'standard',
        ])->assertRedirect();

        $project = Project::where('key', 'OVR')->firstOrFail();
        $this->assertSame(ProjectProfile::Lite, $project->suggested_profile);
        $this->assertSame(ProjectProfile::Standard, $project->profile);

        $this->actingAs($pm)->post(route('projects.activate', $project))->assertRedirect();
        $this->assertSame(ProjectStatus::Active, $project->fresh()->status);
    }

    public function test_lite_project_hides_sprints_and_forbids_sprints_route(): void
    {
        $pm = User::factory()->pm()->create();
        $lite = Project::factory()->lite()->create();

        $this->actingAs($pm)
            ->get(route('projects.show', $lite))
            ->assertOk()
            ->assertDontSee('href="'.route('projects.sprints.index', $lite).'"', false);

        $this->actingAs($pm)
            ->get(route('projects.sprints.index', $lite))
            ->assertForbidden();
    }
}
