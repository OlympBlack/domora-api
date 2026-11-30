<?php

namespace App\Http\Requests;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reportable_type' => ['required', Rule::in(['listing', 'user'])],
            'reportable_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:120'],
            'details' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $exists = $this->input('reportable_type') === 'listing'
                    ? Listing::whereKey((int) $this->input('reportable_id'))->exists()
                    : User::whereKey((int) $this->input('reportable_id'))->exists();

                if (! $exists) {
                    $validator->errors()->add('reportable_id', 'La cible du signalement est introuvable.');
                }
            },
        ];
    }
}
