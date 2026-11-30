<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingRequest extends FormRequest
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
        $newProperty = ! $this->filled('property_id');

        return [
            'property_id' => ['nullable', 'integer'],
            'property_type' => [Rule::when($newProperty, ['required'], ['nullable']), Rule::in(['apartment', 'house', 'villa', 'land', 'office', 'shop', 'warehouse'])],
            'address' => [Rule::when($newProperty, ['required'], ['nullable']), 'string', 'max:255'],
            'city' => [Rule::when($newProperty, ['required'], ['nullable']), 'string', 'max:120'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'surface' => [Rule::when($newProperty, ['required'], ['nullable']), 'numeric', 'min:1'],
            'rooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'floor' => ['nullable', 'integer', 'min:0'],
            'year_built' => ['nullable', 'integer', 'min:1800', 'max:2100'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:80'],
            'kind' => ['required', Rule::in(['sale', 'rent'])],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'price' => ['required', 'numeric', 'min:1'],
            'submit' => ['boolean'],
            'is_available_immediately' => ['boolean'],
            'available_from' => [
                Rule::when($this->has('is_available_immediately') && ! $this->boolean('is_available_immediately'), ['required', 'date', 'after_or_equal:today'], ['nullable', 'date']),
            ],
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'plans' => ['nullable', 'array', 'max:3'],
            'plans.*' => ['file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ];
    }
}
