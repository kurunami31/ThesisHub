<?php

namespace App\Http\Requests\Chair;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('decide', $this->route('proposal'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approved', 'rejected', 'revision'])],
            'notes' => ['nullable', 'string', 'max:2000', 'required_if:decision,rejected,revision'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'notes.required_if' => 'A rejection or a return for revision needs a reason the group can act on.',
        ];
    }
}
