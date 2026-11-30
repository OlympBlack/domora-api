<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BecomeProRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:180'],
            'registration_number' => ['required', 'string', 'max:120'],
            'professional_document' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:4096'],
        ];
    }
}
