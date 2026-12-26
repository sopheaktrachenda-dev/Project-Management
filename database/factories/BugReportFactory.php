<?php

namespace Database\Factories;

use App\Enums\BugEnvironment;
use App\Enums\BugSeverity;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BugReport>
 */
class BugReportFactory extends Factory
{
    protected $model = BugReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'work_item_id' => null,
            'related_item_id' => null,
            'reported_by' => User::factory()->qa(),
            'title' => fake()->sentence(5),
            'severity' => BugSeverity::S3,
            'environment' => BugEnvironment::Staging,
            'steps' => '1. Open page\n2. Submit form',
            'expected_result' => 'Action completes successfully.',
            'actual_result' => 'Error banner appears.',
            'routing_flag' => 'Needs triage',
        ];
    }
}
