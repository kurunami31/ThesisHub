<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreSpecializationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', 'unique:specializations,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
        ];
    }
}
