<?php

use App\Actions\Alerts\DeliverWebhookAction;
use App\Enums\MonitorState;
use App\Exceptions\SsrfValidationException;
use App\Models\AlertChannel;
use App\Models\Monitor;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

it('posts the correct json payload shape to the webhook target', function (): void {
    Http::fake(['93.184.216.34/*' => Http::response('ok', 200)]);

    $monitor = Monitor::factory()->create([
        'name' => 'My API',
        'url' => 'https://93.184.216.34/health',
    ]);
    $channel = AlertChannel::factory()->for($monitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);

    app(DeliverWebhookAction::class)->execute(
        $channel,
        $monitor,
        MonitorState::Up,
        MonitorState::Down,
        Carbon::parse('2026-12-07 10:00:00')
    );

    Http::assertSent(function ($request) use ($monitor) {
        $body = $request->data();

        return $request->url() === 'https://93.184.216.34/hook'
            && $request->method() === 'POST'
            && $body['event'] === 'monitor.down'
            && $body['monitor']['id'] === $monitor->id
            && $body['monitor']['name'] === 'My API'
            && $body['monitor']['url'] === 'https://93.184.216.34/health'
            && $body['previous_state'] === 'up'
            && $body['new_state'] === 'down'
            && $body['changed_at'] === '2026-12-07T10:00:00Z';
    });
});

it('builds the event name from the new state', function (): void {
    Http::fake(['93.184.216.34/*' => Http::response('ok', 200)]);

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);
    $channel = AlertChannel::factory()->for($monitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);

    app(DeliverWebhookAction::class)->execute(
        $channel,
        $monitor,
        MonitorState::Down,
        MonitorState::Up,
        Carbon::parse('2026-12-07 10:00:00')
    );

    Http::assertSent(fn ($request) => $request->data()['event'] === 'monitor.up');
});

it('re-validates the webhook url with SafePublicUrl at delivery time', function (): void {
    Http::fake();

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);
    $channel = AlertChannel::factory()->for($monitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);
    // Simulate DNS having moved to a private address between creation and delivery.
    $channel->forceFill(['target' => 'http://127.0.0.1/hook'])->save();

    expect(fn () => app(DeliverWebhookAction::class)->execute(
        $channel,
        $monitor,
        MonitorState::Up,
        MonitorState::Down,
        Carbon::parse('2026-12-07 10:00:00')
    ))->toThrow(SsrfValidationException::class);

    Http::assertNothingSent();
});

it('pins the connection to the validated ip via CURLOPT_RESOLVE', function (): void {
    $capturedOptions = null;
    Http::fake(function ($request, $options) use (&$capturedOptions) {
        $capturedOptions = $options;

        return Http::response('ok', 200);
    });

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);
    $channel = AlertChannel::factory()->for($monitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);

    app(DeliverWebhookAction::class)->execute(
        $channel,
        $monitor,
        MonitorState::Up,
        MonitorState::Down,
        Carbon::parse('2026-12-07 10:00:00')
    );

    expect($capturedOptions['curl'][CURLOPT_RESOLVE] ?? null)->toBe(['93.184.216.34:443:93.184.216.34']);
});

it('throws on a non-2xx response so the job retries', function (): void {
    Http::fake(['93.184.216.34/*' => Http::response('fail', 500)]);

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);
    $channel = AlertChannel::factory()->for($monitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);

    expect(fn () => app(DeliverWebhookAction::class)->execute(
        $channel,
        $monitor,
        MonitorState::Up,
        MonitorState::Down,
        Carbon::parse('2026-12-07 10:00:00')
    ))->toThrow(RequestException::class);
});

it('has a 10 second timeout', function (): void {
    $capturedOptions = null;
    Http::fake(function ($request, $options) use (&$capturedOptions) {
        $capturedOptions = $options;

        return Http::response('ok', 200);
    });

    $monitor = Monitor::factory()->create(['url' => 'https://93.184.216.34/health']);
    $channel = AlertChannel::factory()->for($monitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);

    app(DeliverWebhookAction::class)->execute(
        $channel,
        $monitor,
        MonitorState::Up,
        MonitorState::Down,
        Carbon::parse('2026-12-07 10:00:00')
    );

    expect($capturedOptions['timeout'] ?? null)->toBe(10);
});
