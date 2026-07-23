<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ActivityRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'caloriesBurned' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'durationMinutes' => ['nullable', 'integer', 'between:1,1440'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'occurredAt' => ['required', 'date', 'before_or_equal:now'],
            'timezone' => ['sometimes', 'timezone:all'],
            'affectsDailyTarget' => ['required', 'boolean'],
        ];
    }
}
