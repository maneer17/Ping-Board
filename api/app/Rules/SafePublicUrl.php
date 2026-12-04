<?php

namespace App\Rules;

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
        $parts = is_string($value) ? parse_url($value) : false;

        if ($parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || ($parts['host'] ?? '') === '') {
            $fail('The :attribute must be a valid http or https URL.');

            return;
        }

        $host = trim($parts['host'], '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false
            ? [$host]
            : $this->resolve($host);

        if ($addresses === []) {
            $fail('The :attribute host could not be resolved.');

            return;
        }

        foreach ($addresses as $address) {
            if (! $this->isPublicAddress($address)) {
                $fail('The :attribute must not point to a private, loopback or link-local address.');

                return;
            }
        }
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
