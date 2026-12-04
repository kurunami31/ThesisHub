<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacultyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $faculty = $this->route('faculty');

        return [
            'department_id' => ['required', 'exists:departments,id'],
            'employee_number' => ['required', 'string', 'max:30', Rule::unique('faculty_profiles', 'employee_number')->ignore($faculty)],
            'academic_rank' => ['required', 'string', 'max:60'],
            'max_advisees' => ['required', 'integer', 'min:1', 'max:20'],
            'specialization_ids' => ['nullable', 'array'],
            'specialization_ids.*' => ['exists:specializations,id'],
        ];
    }
}
