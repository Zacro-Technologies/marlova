<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dateOfBirth' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after_or_equal:1900-01-01'],
            'sexForEnergyCalculation' => ['required', Rule::in(['female', 'male'])],
            'heightCm' => ['required', 'numeric', 'between:100,250'],
            'weightKg' => ['required', 'numeric', 'between:30,350'],
            'activityLevel' => ['required', Rule::in(['low', 'moderate', 'high'])],
            'preferredUnits' => ['required', Rule::in(['metric', 'imperial'])],
            'handLengthMm' => ['nullable', 'integer', 'between:80,300'],
            'palmWidthMm' => ['nullable', 'integer', 'between:40,180'],
            'handSetupSkipped' => ['sometimes', 'boolean'],
            'timezone' => ['required', 'timezone:all'],
        ];
    }
}
