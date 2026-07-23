<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GoalRequest extends FormRequest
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
            'baseCalories' => ['required', 'integer', 'between:500,10000'],
            'proteinG' => ['nullable', 'numeric', 'between:0,2000'],
            'carbohydratesG' => ['nullable', 'numeric', 'between:0,3000'],
            'fatG' => ['nullable', 'numeric', 'between:0,2000'],
        ];
    }
}
