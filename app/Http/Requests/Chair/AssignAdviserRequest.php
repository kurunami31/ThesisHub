<?php

namespace App\Http\Requests\Chair;

use Illuminate\Foundation\Http\FormRequest;

class AssignAdviserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assignAdviser', $this->route('group'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'faculty_profile_id' => ['required', 'integer', 'exists:faculty_profiles,id'],
            'reason' => ['nullable', 'string', 'max:255'],
            'is_override' => ['nullable', 'boolean'],
        ];
    }
}
