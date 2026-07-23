<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateMealRequest extends FormRequest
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
            'category' => ['required', Rule::in(['breakfast', 'lunch', 'dinner', 'snack'])],
            'sourceType' => ['required', Rule::in(['prepared', 'commercial'])],
            'loggedAt' => ['required', 'date', 'before_or_equal:now'],
            'timezone' => ['required', 'timezone:all'],
            'userDescription' => ['nullable', 'string', 'max:2000'],
            'product' => ['nullable', 'array'],
            'product.name' => ['nullable', 'string', 'max:255'],
            'product.brand' => ['nullable', 'string', 'max:255'],
            'product.variant' => ['nullable', 'string', 'max:255'],
            'product.packageSize' => ['nullable', 'string', 'max:255'],
        ];
    }
}
