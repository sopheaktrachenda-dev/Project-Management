<?php

namespace Database\Factories;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sprint>
 */
class SprintFactory extends Factory
{
    protected $model = Sprint::class;

    private static int $sequenceOffset = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $offset = self::$sequenceOffset++ * 21;
        $start = now()->startOfDay()->addDays($offset);

        return [
            'project_id' => Project::factory(),
            'name' => 'Sprint '.(self::$sequenceOffset),
            'goal' => fake()->sentence(6),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays(13)->toDateString(),
            'status' => SprintStatus::Planned,
            'capacity_points' => null,
            'over_capacity_note' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => SprintStatus::Active,
            'capacity_points' => 20,
            'started_at' => now()->subDays(3),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => SprintStatus::Completed,
            'capacity_points' => 20,
            'started_at' => now()->subDays(20),
            'completed_at' => now()->subDays(6),
        ]);
    }
}
