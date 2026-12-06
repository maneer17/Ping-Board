<?php

use App\Actions\Monitors\PerformCheckAction;
use App\Enums\MonitorState;
use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

it('records a successful check with status code and positive response time', function (): void {
    Http::fake(['93.184.216.34/*' => Http::response('ok', 200)]);

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);

    app()->call([new CheckMonitorJob($monitor), 'handle']);

    $check = $monitor->checks()->sole();

    expect($check->status_code)->toBe(200)
        ->and($check->response_time_ms)->toBeInt()->toBeGreaterThanOrEqual(0)
        ->and($check->error)->toBeNull();
});

it('records a 500 response as status_code 500', function (): void {
    Http::fake(['93.184.216.34/*' => Http::response('error', 500)]);

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);

    app()->call([new CheckMonitorJob($monitor), 'handle']);

    $check = $monitor->checks()->sole();

    expect($check->status_code)->toBe(500)
        ->and($check->error)->toBeNull();
});

it('records a connection exception as an error with no status code', function (): void {
    Http::fake(function () {
        throw new ConnectionException('Connection timed out');
    });

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);

    app()->call([new CheckMonitorJob($monitor), 'handle']);

    $check = $monitor->checks()->sole();

    expect($check->status_code)->toBeNull()
        ->and($check->response_time_ms)->toBeNull()
        ->and($check->error)->toBe('Connection timed out');
});

it('rejects a monitor whose url now fails SafePublicUrl without making an http call', function (): void {
    Http::fake();

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);
    $monitor->forceFill(['url' => 'http://127.0.0.1/admin'])->save();

    app()->call([new CheckMonitorJob($monitor), 'handle']);

    Http::assertNothingSent();

    $check = $monitor->checks()->sole();

    expect($check->status_code)->toBeNull()
        ->and($check->response_time_ms)->toBeNull()
        ->and($check->error)->not->toBeNull();
});

it('records a redirect response without following it', function (): void {
    Http::fake(['93.184.216.34/*' => Http::response('', 302, ['Location' => 'https://93.184.216.34/other'])]);

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);

    app()->call([new CheckMonitorJob($monitor), 'handle']);

    Http::assertSentCount(1);

    $check = $monitor->checks()->sole();

    expect($check->status_code)->toBe(302)
        ->and($check->error)->toBeNull();
});

it('has a 10 second job timeout', function (): void {
    $monitor = Monitor::factory()->create();

    expect((new CheckMonitorJob($monitor))->timeout)->toBe(10);
});

it('builds the curl resolve option pinning the request to the validated ip', function (): void {
    $options = PerformCheckAction::buildResolveOption('https://example.com:8443/health', '93.184.216.34');

    expect($options)->toBe([
        'curl' => [
            CURLOPT_RESOLVE => ['example.com:8443:93.184.216.34'],
        ],
    ]);
});

it('defaults the port to 80 for http and 443 for https when none is given', function (): void {
    expect(PerformCheckAction::buildResolveOption('http://example.com/x', '93.184.216.34'))
        ->toBe(['curl' => [CURLOPT_RESOLVE => ['example.com:80:93.184.216.34']]]);

    expect(PerformCheckAction::buildResolveOption('https://example.com/x', '93.184.216.34'))
        ->toBe(['curl' => [CURLOPT_RESOLVE => ['example.com:443:93.184.216.34']]]);
});

it('rejects a monitor whose host only resolves to ipv6, without making an http call', function (): void {
    Http::fake();

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);
    $monitor->forceFill(['url' => 'http://[2606:2800:220:1:248:1893:25c8:1946]/'])->save();

    app()->call([new CheckMonitorJob($monitor), 'handle']);

    Http::assertNothingSent();

    $check = $monitor->checks()->sole();

    expect($check->status_code)->toBeNull()
        ->and($check->response_time_ms)->toBeNull()
        ->and($check->error)->toContain('must resolve to an IPv4 address');
});

it('does not create a second incident when the same up-monitor fails twice sequentially', function (): void {
    // Best-effort regression. In a single-process sync queue, these dispatches run
    // sequentially — this test proves the state-machine-based guard. Real
    // concurrent-worker races still rely on UpdateMonitorStateAction's
    // lockForUpdate() wrapping the read-decide-write sequence.
    Http::fake(['93.184.216.34/*' => Http::response('err', 500)]);

    $monitor = Monitor::factory()->create([
        'url' => 'https://93.184.216.34/health',
        'state' => MonitorState::Up,
    ]);
    $monitor->checks()->create([
        'status_code' => 500,
        'response_time_ms' => 10,
        'error' => null,
        'checked_at' => now()->subMinute(),
    ]);

    app()->call([new CheckMonitorJob($monitor), 'handle']);
    app()->call([new CheckMonitorJob($monitor), 'handle']);

    expect($monitor->incidents()->count())->toBe(1);
});
