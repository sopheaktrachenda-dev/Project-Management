<?php

namespace App\Http\Requests;

use App\Enums\BugEnvironment;
use App\Enums\BugSeverity;
use App\Models\BugReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBugReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [BugReport::class, $this->route('project')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'title' => ['required', 'string', 'max:200'],
            'severity' => ['required', Rule::enum(BugSeverity::class)],
            'environment' => ['required', Rule::enum(BugEnvironment::class)],
            'steps' => ['required', 'string', 'max:5000'],
            'expected_result' => ['required', 'string', 'max:3000'],
            'actual_result' => ['required', 'string', 'max:3000'],
            'related_item_id' => [
                'nullable',
                'integer',
                Rule::exists('work_items', 'id')->where(fn ($query) => $query->where('project_id', $project->id)),
            ],
        ];
    }
}
