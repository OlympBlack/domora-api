<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->has('is_available_immediately')) {
            $this->merge(['is_available_immediately' => $this->boolean('is_available_immediately')]);
        }
    }

    public function rules(): array
    {
        return [
            'property_type' => ['sometimes', Rule::in(['apartment', 'house', 'villa', 'land', 'office', 'shop', 'warehouse'])],
            'address' => ['sometimes', 'string', 'max:255'],
            'city' => ['sometimes', 'string', 'max:120'],
            'neighborhood' => ['sometimes', 'nullable', 'string', 'max:120'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'surface' => ['sometimes', 'numeric', 'min:1'],
            'rooms' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'bedrooms' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'bathrooms' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'features' => ['sometimes', 'nullable', 'array'],
            'features.*' => ['string', 'max:80'],
            'kind' => ['sometimes', Rule::in(['sale', 'rent'])],
            'title' => ['sometimes', 'string', 'max:180'],
            'description' => ['sometimes', 'string', 'min:20', 'max:10000'],
            'price' => ['sometimes', 'numeric', 'min:1'],
            'is_available_immediately' => ['boolean'],
            'available_from' => [
                Rule::when($this->has('is_available_immediately') && ! $this->boolean('is_available_immediately'), ['required', 'date', 'after_or_equal:today'], ['nullable', 'date']),
            ],
            'removed_media' => ['nullable', 'array'],
            'removed_media.*' => ['integer'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
