<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndPoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->pm()->create(['password' => 'secret123']);

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_developer_sees_only_projects_they_belong_to(): void
    {
        $dev = User::factory()->developer()->create();
        $assigned = Project::factory()->create(['name' => 'Assigned Alpha']);
        $hidden = Project::factory()->create(['name' => 'Secret Beta']);
        $assigned->members()->attach($dev);

        $response = $this->actingAs($dev)->get(route('projects.index'));

        $response->assertOk()
            ->assertSee('Assigned Alpha')
            ->assertDontSee('Secret Beta');
    }

    public function test_qa_cannot_access_unassigned_project(): void
    {
        $qa = User::factory()->qa()->create();
        $hidden = Project::factory()->create();

        $this->actingAs($qa)->get(route('projects.show', $hidden))->assertForbidden();
        $this->actingAs($qa)->get(route('projects.board.index', $hidden))->assertForbidden();
    }

    public function test_only_pm_and_admin_can_create_projects(): void
    {
        $dev = User::factory()->developer()->create();
        $po = User::factory()->po()->create();
        $qa = User::factory()->qa()->create();
        $pm = User::factory()->pm()->create();

        $payload = [
            'key' => 'NEW',
            'name' => 'New Initiative',
            'team_size' => 4,
            'duration_weeks' => 8,
            'criticality' => 'medium',
        ];

        $this->actingAs($dev)->post(route('projects.store'), $payload)->assertForbidden();
        $this->actingAs($po)->post(route('projects.store'), $payload)->assertForbidden();
        $this->actingAs($qa)->post(route('projects.store'), $payload)->assertForbidden();
        $this->actingAs($pm)->post(route('projects.store'), $payload)->assertRedirect();

        $this->assertDatabaseHas('projects', ['key' => 'NEW']);
    }

    public function test_only_pm_and_admin_can_create_sprints(): void
    {
        $dev = User::factory()->developer()->create();
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->standard()->create();
        $project->members()->attach($dev);

        $payload = [
            'name' => 'Sprint 1',
            'goal' => 'Ship MVP',
            'start_date' => '2026-12-28',
            'end_date' => '2027-01-10',
        ];

        $this->actingAs($dev)->post(route('projects.sprints.store', $project), $payload)->assertForbidden();
        $this->actingAs($admin)->post(route('projects.sprints.store', $project), $payload)->assertRedirect();

        $this->assertDatabaseHas('sprints', ['project_id' => $project->id, 'name' => 'Sprint 1']);
    }
}
