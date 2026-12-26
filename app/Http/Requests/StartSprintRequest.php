<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartSprintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('start', $this->route('sprint')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'capacity_points' => ['required', 'integer', 'min:0', 'max:1000'],
            'over_capacity_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
