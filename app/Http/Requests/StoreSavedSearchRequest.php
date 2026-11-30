<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSavedSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'criteria' => ['required', 'array'],
            'criteria.city' => ['nullable', 'string', 'max:120'],
            'criteria.kind' => ['nullable', 'string', 'in:sale,rent'],
            'criteria.property_type' => ['nullable', 'string', 'max:60'],
            'criteria.min_price' => ['nullable', 'numeric', 'min:0'],
            'criteria.max_price' => ['nullable', 'numeric', 'min:0'],
            'criteria.min_surface' => ['nullable', 'numeric', 'min:0'],
            'criteria.rooms' => ['nullable', 'integer', 'min:0'],
            'alerts_enabled' => ['boolean'],
        ];
    }
}
