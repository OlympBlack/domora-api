<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isProfessional = $this->input('partner_type') === 'professional';

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'partner_type' => ['required', Rule::in(['individual', 'professional'])],
            'consent' => ['required', 'accepted'],
            'show_phone' => ['boolean'],
            'show_email' => ['boolean'],
            'company_name' => [Rule::when($isProfessional, ['required', 'string', 'max:180'], ['nullable', 'string', 'max:180'])],
            'registration_number' => [Rule::when($isProfessional, ['required', 'string', 'max:120'], ['nullable', 'string', 'max:120'])],
            'professional_document' => [Rule::when($isProfessional, ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:4096'], ['nullable'])],
        ];
    }
}
