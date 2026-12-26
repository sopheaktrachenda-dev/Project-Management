<?php

namespace App\Http\Requests;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\WorkItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [WorkItem::class, $this->route('project')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'type' => ['required', Rule::enum(ItemType::class)],
            'epic_id' => [
                'nullable',
                'integer',
                Rule::exists('work_items', 'id')->where(
                    fn ($query) => $query->where('project_id', $project->id)->where('type', ItemType::Epic->value),
                ),
            ],
            'sprint_id' => [
                'nullable',
                'integer',
                Rule::exists('sprints', 'id')->where(
                    fn ($query) => $query->where('project_id', $project->id)->where('status', '!=', 'completed'),
                ),
            ],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'acceptance_criteria' => ['nullable', 'string', 'max:5000'],
            'story_points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'priority' => ['required', Rule::enum(ItemPriority::class)],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::enum(ItemStatus::class)],
        ];
    }
}
