<?php

namespace App\Http\Requests\Monitors;

use App\Rules\SafePublicUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMonitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'url' => ['sometimes', 'required', 'string', 'max:2048', 'bail', new SafePublicUrl],
            'interval_minutes' => ['sometimes', 'required', 'integer', Rule::in([1, 5, 10])],
            'expected_status' => ['sometimes', 'integer', 'between:100,599'],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }
}
