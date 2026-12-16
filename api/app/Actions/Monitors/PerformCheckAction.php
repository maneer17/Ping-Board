<?php

namespace App\Actions\Monitors;

use App\Exceptions\SsrfValidationException;
use App\Models\Check;
use App\Models\Monitor;
use App\Rules\SafePublicUrl;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PerformCheckAction
{
    public function __construct(private UpdateMonitorStateAction $updateState) {}

    public function execute(Monitor $monitor): void
    {
        $check = $this->recordCheck($monitor);

        $this->updateState->execute($monitor, $check);
    }

    private function recordCheck(Monitor $monitor): Check
    {
        try {
            $ip = (new SafePublicUrl)->resolveValidIp($monitor->url);
        } catch (SsrfValidationException $e) {
            return $monitor->checks()->create([
                'status_code' => null,
                'response_time_ms' => null,
                'error' => 'URL rejected at check time: '.$e->getMessage(),
                'checked_at' => now(),
            ]);
        }

        $startedAt = microtime(true);

        try {
            $response = Http::withOptions(SafePublicUrl::buildResolveOption($monitor->url, $ip))
                ->timeout(10)
                ->withOptions(['allow_redirects' => false])
                ->get($monitor->url);

            return $monitor->checks()->create([
                'status_code' => $response->status(),
                'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'error' => null,
                'checked_at' => now(),
            ]);
        } catch (ConnectionException $e) {
            return $monitor->checks()->create([
                'status_code' => null,
                'response_time_ms' => null,
                'error' => $e->getMessage(),
                'checked_at' => now(),
            ]);
        }
    }
}
