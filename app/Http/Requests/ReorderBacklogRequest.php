<?php

namespace App\Http\Requests;

use App\Models\WorkItem;
use Illuminate\Foundation\Http\FormRequest;

class ReorderBacklogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reorder', [WorkItem::class, $this->route('project')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'distinct', 'exists:work_items,id'],
        ];
    }
}
