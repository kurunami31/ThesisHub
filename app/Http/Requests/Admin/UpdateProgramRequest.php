<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $program = $this->route('program');

        return [
            'code' => ['required', 'string', 'max:10', Rule::unique('programs', 'code')->ignore($program), 'alpha_dash'],
            'name' => ['required', 'string', 'max:120'],
            'department_id' => ['required', 'exists:departments,id'],
        ];
    }
}
