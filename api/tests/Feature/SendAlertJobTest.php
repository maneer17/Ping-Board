<?php

use App\Actions\Alerts\DeliverEmailAction;
use App\Actions\Alerts\DeliverWebhookAction;
use App\Enums\MonitorState;
use App\Jobs\SendAlertJob;
use App\Models\AlertChannel;
use App\Models\Monitor;
use Illuminate\Support\Carbon;
use Mockery\MockInterface;

it('is queued on the alerts queue with 3 tries and backoff 30, 120', function (): void {
    $monitor = Monitor::factory()->create();
    $channel = AlertChannel::factory()->for($monitor)->create();

    $job = new SendAlertJob($channel, $monitor, MonitorState::Up, MonitorState::Down, Carbon::now());

    expect($job->queue)->toBe('alerts')
        ->and($job->tries)->toBe(3)
        ->and($job->backoff)->toBe([30, 120])
        ->and($job->timeout)->toBe(15);
});

it('delegates to DeliverWebhookAction for a webhook channel', function (): void {
    $monitor = Monitor::factory()->create();
    $channel = AlertChannel::factory()->for($monitor)->create(['type' => 'webhook']);
    $transitionedAt = Carbon::parse('2026-12-07 10:00:00');

    $this->mock(DeliverWebhookAction::class, function (MockInterface $mock) use ($channel, $monitor, $transitionedAt) {
        $mock->shouldReceive('execute')
            ->once()
            ->with(
                Mockery::on(fn ($arg) => $arg->is($channel)),
                Mockery::on(fn ($arg) => $arg->is($monitor)),
                MonitorState::Up,
                MonitorState::Down,
                $transitionedAt
            );
    });

    $job = new SendAlertJob($channel, $monitor, MonitorState::Up, MonitorState::Down, $transitionedAt);
    app()->call([$job, 'handle']);
});

it('delegates to DeliverEmailAction for an email channel', function (): void {
    $monitor = Monitor::factory()->create();
    $channel = AlertChannel::factory()->for($monitor)->create(['type' => 'email']);
    $transitionedAt = Carbon::parse('2026-12-07 10:00:00');

    $this->mock(DeliverEmailAction::class, function (MockInterface $mock) use ($channel, $monitor, $transitionedAt) {
        $mock->shouldReceive('execute')
            ->once()
            ->with(
                Mockery::on(fn ($arg) => $arg->is($channel)),
                Mockery::on(fn ($arg) => $arg->is($monitor)),
                MonitorState::Up,
                MonitorState::Down,
                $transitionedAt
            );
    });

    $job = new SendAlertJob($channel, $monitor, MonitorState::Up, MonitorState::Down, $transitionedAt);
    app()->call([$job, 'handle']);
});
