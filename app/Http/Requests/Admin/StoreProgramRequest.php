<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:10', 'unique:programs,code', 'alpha_dash'],
            'name' => ['required', 'string', 'max:120'],
            'department_id' => ['required', 'exists:departments,id'],
        ];
    }
}
