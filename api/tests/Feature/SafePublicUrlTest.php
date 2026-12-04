<?php

use App\Exceptions\SsrfValidationException;
use App\Rules\SafePublicUrl;

it('resolves a safe url to its ip', function (): void {
    $ip = (new SafePublicUrl)->resolveValidIp('https://93.184.216.34/health');

    expect($ip)->toBe('93.184.216.34');
});

it('rejects a non-http(s) url', function (string $url): void {
    (new SafePublicUrl)->resolveValidIp($url);
})->with([
    'ftp' => 'ftp://93.184.216.34/file',
    'javascript' => 'javascript:alert(1)',
    'file' => 'file:///etc/passwd',
    'no scheme' => '93.184.216.34',
    'not a url' => 'not a url',
])->throws(SsrfValidationException::class, 'The :attribute must be a valid http or https URL.');

it('rejects a url whose host is loopback, private or link-local', function (string $url): void {
    (new SafePublicUrl)->resolveValidIp($url);
})->with([
    'ipv4 loopback' => 'http://127.0.0.1',
    'localhost name' => 'http://localhost',
    'ipv4 10/8' => 'http://10.0.0.5',
    'ipv4 192.168/16' => 'http://192.168.1.1',
    'ipv4 172.16/12' => 'http://172.16.0.1',
    'link-local metadata' => 'http://169.254.169.254/latest/meta-data',
    'unspecified' => 'http://0.0.0.0',
    'ipv6 loopback' => 'http://[::1]',
    'ipv4-mapped ipv6 loopback' => 'http://[::ffff:127.0.0.1]',
    'cgnat 100.64/10' => 'http://100.64.0.1',
    'benchmarking 198.18/15' => 'http://198.18.0.1',
    'ietf 192.0.0/24' => 'http://192.0.0.1',
    'test-net 192.0.2/24' => 'http://192.0.2.1',
    'ipv4 multicast' => 'http://224.0.0.1',
    'ipv6 multicast' => 'http://[ff02::1]',
    'ipv6 unique local' => 'http://[fc00::1]',
    'ipv6 link-local' => 'http://[fe80::1]',
    'ipv6 site-local' => 'http://[fec0::1]',
    'ipv6 discard prefix' => 'http://[100::1]',
    'ipv6 documentation' => 'http://[2001:db8::1]',
    'ipv4-mapped cgnat' => 'http://[::ffff:100.64.0.1]',
    'nat64 wrapping loopback' => 'http://[64:ff9b::7f00:1]',
    '6to4 wrapping loopback' => 'http://[2002:7f00:1::]',
])->throws(SsrfValidationException::class, 'The :attribute must not point to a private, loopback or link-local address.');

it('rejects a url whose host cannot be resolved', function (): void {
    (new SafePublicUrl)->resolveValidIp('http://does-not-exist.invalid');
})->throws(SsrfValidationException::class, 'The :attribute host could not be resolved.');

it('rejects a public host that only resolves to ipv6', function (): void {
    (new SafePublicUrl)->resolveValidIp('http://[2606:2800:220:1:248:1893:25c8:1946]');
})->throws(SsrfValidationException::class, 'The :attribute must resolve to an IPv4 address.');
