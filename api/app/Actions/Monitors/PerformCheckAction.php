<?php

namespace App\Actions\Monitors;

use App\Exceptions\SsrfValidationException;
use App\Models\Monitor;
use App\Rules\SafePublicUrl;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PerformCheckAction
{
    public function execute(Monitor $monitor): void
    {
        try {
            $ip = (new SafePublicUrl)->resolveValidIp($monitor->url);
        } catch (SsrfValidationException $e) {
            $monitor->checks()->create([
                'status_code' => null,
                'response_time_ms' => null,
                'error' => 'URL rejected at check time: '.$e->getMessage(),
                'checked_at' => now(),
            ]);

            return;
        }

        $startedAt = microtime(true);

        try {
            $response = Http::withOptions(static::buildResolveOption($monitor->url, $ip))
                ->timeout(10)
                ->withOptions(['allow_redirects' => false])
                ->get($monitor->url);

            $monitor->checks()->create([
                'status_code' => $response->status(),
                'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'error' => null,
                'checked_at' => now(),
            ]);
        } catch (ConnectionException $e) {
            $monitor->checks()->create([
                'status_code' => null,
                'response_time_ms' => null,
                'error' => $e->getMessage(),
                'checked_at' => now(),
            ]);
        }
    }

    /**
     * Pin the HTTP client's connection to the IP that resolveValidIp() just validated,
     * so curl doesn't perform its own independent DNS resolution for the real request
     * (which would reopen the DNS-rebinding window SafePublicUrl just closed). The Host
     * header and TLS SNI still carry the original hostname, since CURLOPT_RESOLVE only
     * overrides where the connection goes, not what is sent.
     *
     * @return array{curl: array<int, array<int, string>>}
     */
    public static function buildResolveOption(string $url, string $ip): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? 'http');
        $host = trim($parts['host'] ?? '', '[]');
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        return [
            'curl' => [
                CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"],
            ],
        ];
    }
}
