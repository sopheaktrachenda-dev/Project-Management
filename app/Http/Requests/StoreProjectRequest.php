<?php

namespace App\Http\Requests;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'min:2', 'max:10', 'regex:/^[A-Za-z][A-Za-z0-9]*$/', Rule::unique('projects', 'key')],
            'name' => ['required', 'string', 'max:120'],
            'objective' => ['nullable', 'string', 'max:2000'],
            'team_size' => ['required', 'integer', 'min:1', 'max:200'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:260'],
            'has_external_customer' => ['boolean'],
            'has_contract' => ['boolean'],
            'criticality' => ['required', Rule::enum(Criticality::class)],
            'profile' => ['nullable', Rule::enum(ProjectProfile::class)],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'key' => strtoupper(trim((string) $this->input('key'))),
            'has_external_customer' => $this->boolean('has_external_customer'),
            'has_contract' => $this->boolean('has_contract'),
        ]);
    }
}
