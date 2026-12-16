<?php

namespace App\Http\Requests\AlertChannels;

use App\Enums\AlertChannelType;
use App\Models\AlertChannel;
use App\Rules\SafePublicUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAlertChannelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * target's format depends on the channel's existing type, which isn't part of
     * the request body (PATCH only accepts target/is_active, never type). FormRequest
     * validation runs before the controller's own ownership check, so this lookup
     * MUST be scoped to the authenticated user's own monitors itself — an unscoped
     * lookup would resolve another user's channel's real type and let its specific
     * 422 message (e.g. "must be a valid URL" vs "must be a valid email") leak that
     * type to a user who doesn't own it, before the controller ever gets a chance
     * to 404. Scoped this way, an unowned or nonexistent channel always falls back
     * to the same default shape, so no type-specific signal escapes before the
     * controller's findOrFail() returns 404.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $channel = AlertChannel::query()
            ->whereKey($this->route('alertChannel'))
            ->whereHas('monitor', fn ($query) => $query->where('user_id', $this->user()->id))
            ->first();
        $isWebhook = $channel?->type === AlertChannelType::Webhook;

        return [
            'target' => array_values(array_filter([
                'sometimes',
                'required',
                'string',
                $isWebhook ? 'max:2048' : 'max:255',
                $isWebhook ? 'bail' : null,
                $isWebhook ? new SafePublicUrl : 'email',
            ])),
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
