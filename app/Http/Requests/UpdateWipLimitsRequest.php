<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWipLimitsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageWipLimits', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'wip_limits' => ['required', 'array'],
            'wip_limits.*' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
