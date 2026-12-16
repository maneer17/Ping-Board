<?php

namespace App\Rules;

use App\Exceptions\SsrfValidationException;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class SafePublicUrl implements ValidationRule
{
    private const NON_PUBLIC_RANGES = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
        '::/128',
        '::1/128',
        '100::/64',
        '2001:db8::/32',
        'fc00::/7',
        'fe80::/10',
        'fec0::/10',
        'ff00::/8',
    ];

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be a valid http or https URL.');

            return;
        }

        try {
            $this->resolveValidIp($value);
        } catch (SsrfValidationException $e) {
            $fail($e->getMessage());
        }
    }

    /**
     * Resolve the url's host and return a single validated IPv4 address, suitable for
     * pinning an HTTP client's connection so the check-time request can't be subject
     * to a DNS-rebinding attack between validation and the actual request.
     *
     * IPv6 is a deliberate follow-up: a host that resolves only to IPv6 addresses is
     * rejected here rather than "handled", because callers that pin a connection (see
     * PerformCheckAction) only know how to pin an IPv4 address.
     */
    public function resolveValidIp(string $url): string
    {
        $parts = parse_url($url);

        if ($parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || ($parts['host'] ?? '') === '') {
            throw new SsrfValidationException('The :attribute must be a valid http or https URL.');
        }

        $host = trim($parts['host'], '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false
            ? [$host]
            : $this->resolve($host);

        if ($addresses === []) {
            throw new SsrfValidationException('The :attribute host could not be resolved.');
        }

        $ipv4Address = null;

        foreach ($addresses as $address) {
            if (! $this->isPublicAddress($address)) {
                throw new SsrfValidationException('The :attribute must not point to a private, loopback or link-local address.');
            }

            if ($ipv4Address === null && filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                $ipv4Address = $address;
            }
        }

        if ($ipv4Address === null) {
            throw new SsrfValidationException('The :attribute must resolve to an IPv4 address.');
        }

        return $ipv4Address;
    }

    /**
     * Pin an HTTP client's connection to the IP that resolveValidIp() just validated,
     * so curl doesn't perform its own independent DNS resolution for the real request
     * (which would reopen the DNS-rebinding window resolveValidIp() just closed). The
     * Host header and TLS SNI still carry the original hostname, since CURLOPT_RESOLVE
     * only overrides where the connection goes, not what is sent.
     *
     * Shared by PerformCheckAction (checks) and DeliverWebhookAction (webhook alerts),
     * since both need the exact same SSRF-safe pin-then-request pattern.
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

    /**
     * @return list<string>
     */
    private function resolve(string $host): array
    {
        $ipv4 = @gethostbynamel($host) ?: [];
        $ipv6 = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');

        return array_values(array_merge($ipv4, $ipv6));
    }

    private function isPublicAddress(string $address): bool
    {
        $packed = inet_pton($address);

        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 16) {
            $embedded = $this->embeddedIpv4($packed);

            if ($embedded !== null) {
                return $this->isPublicAddress($embedded);
            }
        }

        foreach (self::NON_PUBLIC_RANGES as $range) {
            if ($this->inRange($packed, $range)) {
                return false;
            }
        }

        return true;
    }

    private function embeddedIpv4(string $packed): ?string
    {
        $prefix10 = str_repeat("\0", 10);

        $octets = match (true) {
            str_starts_with($packed, $prefix10."\xff\xff") => substr($packed, 12, 4),
            str_starts_with($packed, "\x00\x64\xff\x9b".str_repeat("\0", 8)) => substr($packed, 12, 4),
            str_starts_with($packed, "\x20\x02") => substr($packed, 2, 4),
            default => null,
        };

        return $octets === null ? null : inet_ntop($octets);
    }

    private function inRange(string $packed, string $cidr): bool
    {
        [$network, $bits] = explode('/', $cidr);
        $networkPacked = inet_pton($network);

        if (strlen($networkPacked) !== strlen($packed)) {
            return false;
        }

        $bits = (int) $bits;
        $fullBytes = intdiv($bits, 8);

        if (substr($packed, 0, $fullBytes) !== substr($networkPacked, 0, $fullBytes)) {
            return false;
        }

        $remainder = $bits % 8;

        if ($remainder === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainder)) & 0xFF;

        return (ord($packed[$fullBytes]) & $mask) === (ord($networkPacked[$fullBytes]) & $mask);
    }
}
