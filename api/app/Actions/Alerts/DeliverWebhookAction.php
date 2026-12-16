<?php

namespace App\Actions\Alerts;

use App\Enums\MonitorState;
use App\Models\AlertChannel;
use App\Models\Monitor;
use App\Rules\SafePublicUrl;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;

class DeliverWebhookAction
{
    /**
     * Re-validates the target with SafePublicUrl at delivery time, not just at channel
     * creation, since DNS could have moved the host to a private address since then —
     * the same TOCTOU reasoning PerformCheckAction applies to monitor URLs. The actual
     * POST is pinned to the validated IP via CURLOPT_RESOLVE so curl's own DNS lookup
     * can't be subject to a rebinding attack between validation and the request.
     *
     * Throws on anything other than a 2xx response so the queued job retries.
     */
    public function execute(
        AlertChannel $channel,
        Monitor $monitor,
        MonitorState $previousState,
        MonitorState $nextState,
        CarbonInterface $transitionedAt,
    ): void {
        $ip = (new SafePublicUrl)->resolveValidIp($channel->target);

        Http::withOptions(SafePublicUrl::buildResolveOption($channel->target, $ip))
            ->timeout(10)
            ->post($channel->target, [
                'event' => "monitor.{$nextState->value}",
                'monitor' => [
                    'id' => $monitor->id,
                    'name' => $monitor->name,
                    'url' => $monitor->url,
                ],
                'previous_state' => $previousState->value,
                'new_state' => $nextState->value,
                'changed_at' => $transitionedAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            ])
            ->throw();
    }
}
