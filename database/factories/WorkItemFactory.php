<?php

namespace Database\Factories;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\Project;
use App\Models\WorkItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkItem>
 */
class WorkItemFactory extends Factory
{
    protected $model = WorkItem::class;

    private static int $itemSeq = 1;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $seq = self::$itemSeq++;

        return [
            'project_id' => Project::factory(),
            'key' => 'TMP-'.$seq.'-'.fake()->unique()->numberBetween(100, 9999),
            'epic_id' => null,
            'sprint_id' => null,
            'type' => ItemType::Story,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'acceptance_criteria' => 'Given valid input, the action succeeds.',
            'story_points' => 3,
            'priority' => ItemPriority::Medium,
            'assignee_id' => null,
            'reporter_id' => null,
            'status' => ItemStatus::Todo,
            'backlog_order' => $seq,
            'needs_triage' => false,
            'is_blocked' => false,
            'status_changed_at' => now(),
            'reopened_count' => 0,
        ];
    }

    public function epic(): static
    {
        return $this->state(fn (): array => ['type' => ItemType::Epic, 'story_points' => null]);
    }

    public function bug(): static
    {
        return $this->state(fn (): array => ['type' => ItemType::Bug]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (): array => [
            'status' => ItemStatus::InProgress,
            'started_at' => now()->subDay(),
            'status_changed_at' => now()->subDay(),
        ]);
    }

    public function done(): static
    {
        return $this->state(fn (): array => [
            'status' => ItemStatus::Done,
            'started_at' => now()->subDays(3),
            'done_at' => now(),
            'status_changed_at' => now(),
        ]);
    }
}
