<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AnalyzeMealRequest extends FormRequest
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
            'imageVersion' => ['required', 'integer', 'min:1'],
            'clientContext' => ['required', 'array'],
            'clientContext.locale' => ['required', 'string', 'max:35'],
            'clientContext.preferredUnits' => ['required', 'in:metric,imperial'],
        ];
    }
}
