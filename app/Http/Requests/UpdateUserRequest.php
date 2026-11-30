<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'account_status' => ['sometimes', Rule::in(['active', 'suspended', 'deleted'])],
            'role' => ['sometimes', 'string', 'exists:roles,slug'],
            'professional_status' => ['sometimes', Rule::in(['none', 'pending', 'approved', 'rejected'])],
        ];
    }
}
