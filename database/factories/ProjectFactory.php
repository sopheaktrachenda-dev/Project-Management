<?php

namespace Database\Factories;

use App\Enums\Criticality;
use App\Enums\ItemStatus;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prefix = strtoupper(fake()->unique()->lexify('???'));

        return [
            'key' => $prefix,
            'name' => fake()->words(3, true),
            'objective' => fake()->sentence(10),
            'team_size' => 5,
            'duration_weeks' => 10,
            'has_external_customer' => false,
            'has_contract' => false,
            'criticality' => Criticality::Medium,
            'suggested_profile' => ProjectProfile::Standard,
            'profile' => ProjectProfile::Standard,
            'status' => ProjectStatus::Draft,
            'next_item_number' => 1,
            'created_by' => User::factory()->pm(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Project $project): void {
            if ($project->boardColumns()->exists()) {
                return;
            }

            foreach (ItemStatus::ordered() as $status) {
                $project->boardColumns()->create([
                    'status' => $status,
                    'wip_limit' => $status === ItemStatus::InProgress ? 3 : null,
                    'position' => $status->position(),
                ]);
            }
        });
    }

    public function lite(): static
    {
        return $this->state(fn (): array => [
            'team_size' => 2,
            'duration_weeks' => 4,
            'has_external_customer' => false,
            'has_contract' => false,
            'criticality' => Criticality::Low,
            'suggested_profile' => ProjectProfile::Lite,
            'profile' => ProjectProfile::Lite,
        ]);
    }

    public function standard(): static
    {
        return $this->state(fn (): array => [
            'team_size' => 5,
            'duration_weeks' => 10,
            'has_external_customer' => false,
            'has_contract' => false,
            'criticality' => Criticality::Medium,
            'suggested_profile' => ProjectProfile::Standard,
            'profile' => ProjectProfile::Standard,
        ]);
    }

    public function formal(): static
    {
        return $this->state(fn (): array => [
            'team_size' => 8,
            'duration_weeks' => 16,
            'has_external_customer' => true,
            'has_contract' => true,
            'criticality' => Criticality::High,
            'suggested_profile' => ProjectProfile::Formal,
            'profile' => ProjectProfile::Formal,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => ProjectStatus::Active]);
    }
}
