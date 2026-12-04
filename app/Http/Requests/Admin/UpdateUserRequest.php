<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(array_column(Role::cases(), 'value'))],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'employee_number' => ['nullable', 'string', 'max:30', Rule::unique('faculty_profiles', 'employee_number')->ignore($user->facultyProfile?->id)],
            'academic_rank' => ['nullable', 'string', 'max:60'],
            'max_advisees' => ['nullable', 'integer', 'min:1', 'max:20'],
            'specialization_ids' => ['nullable', 'array'],
            'specialization_ids.*' => ['exists:specializations,id'],
            'confirm_chair_demotion' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $role = $this->input('role');

            if (in_array($role, ['student'], true) && ! $this->filled('program_id')) {
                $validator->errors()->add('program_id', 'A program is required for students.');
            }

            if (in_array($role, ['adviser', 'chair'], true)) {
                if (! $this->filled('department_id')) {
                    $validator->errors()->add('department_id', 'A department is required for faculty.');
                }
                if (! $this->filled('employee_number')) {
                    $validator->errors()->add('employee_number', 'An employee number is required for faculty.');
                }
                if (! $this->filled('academic_rank')) {
                    $validator->errors()->add('academic_rank', 'An academic rank is required for faculty.');
                }
            }
        });
    }
}
