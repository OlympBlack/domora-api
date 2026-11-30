<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approve', 'correction', 'reject'])],
            'rejection_reason_id' => [
                Rule::when($this->input('decision') !== 'approve', ['required', 'integer', 'exists:rejection_reasons,id'], ['nullable']),
            ],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
