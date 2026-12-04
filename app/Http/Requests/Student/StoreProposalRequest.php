<?php

namespace App\Http\Requests\Student;

use App\Models\Proposal;
use Illuminate\Foundation\Http\FormRequest;

class StoreProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Proposal::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'abstract' => ['required', 'string', 'min:150', 'max:5000'],
            'specialization_id' => ['required', 'integer', 'exists:specializations,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.min' => 'A capstone title needs at least 10 characters to say anything specific.',
            'abstract.min' => 'The abstract must be at least 150 characters — enough to explain the problem and the proposed system.',
        ];
    }
}
