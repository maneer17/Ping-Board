<?php

namespace App\Http\Requests\AlertChannels;

use App\Rules\SafePublicUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAlertChannelRequest extends FormRequest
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
            'type' => ['required', 'string', Rule::in(['webhook', 'email'])],
            'target' => [
                'required',
                'string',
                Rule::when(
                    $this->input('type') === 'webhook',
                    ['max:2048', 'bail', new SafePublicUrl],
                    ['email', 'max:255']
                ),
            ],
        ];
    }
}
