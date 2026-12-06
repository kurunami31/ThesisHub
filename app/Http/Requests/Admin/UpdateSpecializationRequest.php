<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpecializationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $specialization = $this->route('specialization');

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('specializations', 'name')->ignore($specialization)],
            'description' => ['nullable', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
        ];
    }
}
