<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BlockWorkItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('workItem')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'blocked_reason' => ['required', 'string', 'max:500'],
            'blocked_owner_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
