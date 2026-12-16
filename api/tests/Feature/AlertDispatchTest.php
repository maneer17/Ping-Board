<?php

use App\Actions\Monitors\UpdateMonitorStateAction;
use App\Enums\MonitorState;
use App\Jobs\SendAlertJob;
use App\Models\AlertChannel;
use App\Models\Check;
use App\Models\Monitor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

function applyStateUpdate(Monitor $monitor, Check $check): void
{
    app(UpdateMonitorStateAction::class)->execute($monitor->refresh(), $check);
}

function createCheckRecord(Monitor $monitor, ?int $statusCode, string $checkedAt = '2026-11-27 12:00:00'): Check
{
    return $monitor->checks()->create([
        'status_code' => $statusCode,
        'response_time_ms' => $statusCode === null ? null : 100,
        'error' => $statusCode === null ? 'timeout' : null,
        'checked_at' => $checkedAt,
    ]);
}

it('dispatches SendAlertJob to every active channel on up to down', function (): void {
    Queue::fake();
    Carbon::setTestNow('2026-11-27 12:00:05');

    $monitor = Monitor::factory()->create(['state' => MonitorState::Up]);
    $channel = AlertChannel::factory()->for($monitor)->create(['is_active' => true]);
    createCheckRecord($monitor, 500, '2026-11-27 11:55:00');
    $check = createCheckRecord($monitor, 500, '2026-11-27 12:00:00');

    applyStateUpdate($monitor, $check);

    Queue::assertPushed(SendAlertJob::class, function (SendAlertJob $job) use ($channel, $monitor) {
        return $job->channel->is($channel)
            && $job->monitor->is($monitor)
            && $job->previousState === MonitorState::Up
            && $job->nextState === MonitorState::Down
            // transitionedAt is when the state actually changed (now, inside the
            // transaction), not the check's checked_at timestamp.
            && $job->transitionedAt->toDateTimeString() === '2026-11-27 12:00:05'
            && $job->afterCommit === true;
    });
});

it('dispatches SendAlertJob to every active channel on down to up', function (): void {
    Queue::fake();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Down]);
    $channel = AlertChannel::factory()->for($monitor)->create(['is_active' => true]);
    $check = createCheckRecord($monitor, 200, '2026-11-27 12:12:00');

    applyStateUpdate($monitor, $check);

    Queue::assertPushed(SendAlertJob::class, function (SendAlertJob $job) use ($channel) {
        return $job->channel->is($channel)
            && $job->previousState === MonitorState::Down
            && $job->nextState === MonitorState::Up;
    });
});

it('dispatches SendAlertJob on unknown to down', function (): void {
    Queue::fake();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    $channel = AlertChannel::factory()->for($monitor)->create(['is_active' => true]);
    $check = createCheckRecord($monitor, 500, '2026-11-27 12:00:00');

    applyStateUpdate($monitor, $check);

    Queue::assertPushed(SendAlertJob::class, function (SendAlertJob $job) use ($channel) {
        return $job->channel->is($channel)
            && $job->previousState === MonitorState::Unknown
            && $job->nextState === MonitorState::Down;
    });
});

it('does not dispatch SendAlertJob on unknown to up', function (): void {
    Queue::fake();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    AlertChannel::factory()->for($monitor)->create(['is_active' => true]);
    $check = createCheckRecord($monitor, 200);

    applyStateUpdate($monitor, $check);

    Queue::assertNotPushed(SendAlertJob::class);
});

it('does not dispatch SendAlertJob when the state does not change', function (): void {
    Queue::fake();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Up]);
    AlertChannel::factory()->for($monitor)->create(['is_active' => true]);
    $check = createCheckRecord($monitor, 500, '2026-11-27 12:00:00');

    applyStateUpdate($monitor, $check);

    Queue::assertNotPushed(SendAlertJob::class);
});

it('only dispatches to active channels', function (): void {
    Queue::fake();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Up]);
    $active = AlertChannel::factory()->for($monitor)->create(['is_active' => true]);
    AlertChannel::factory()->for($monitor)->create(['is_active' => false]);
    createCheckRecord($monitor, 500, '2026-11-27 11:55:00');
    $check = createCheckRecord($monitor, 500, '2026-11-27 12:00:00');

    applyStateUpdate($monitor, $check);

    Queue::assertPushed(SendAlertJob::class, 1);
    Queue::assertPushed(SendAlertJob::class, fn (SendAlertJob $job) => $job->channel->is($active));
});

it('dispatches one job per active channel', function (): void {
    Queue::fake();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Up]);
    AlertChannel::factory()->for($monitor)->count(3)->create(['is_active' => true]);
    createCheckRecord($monitor, 500, '2026-11-27 11:55:00');
    $check = createCheckRecord($monitor, 500, '2026-11-27 12:00:00');

    applyStateUpdate($monitor, $check);

    Queue::assertPushed(SendAlertJob::class, 3);
});

it('dispatches no jobs when there are no alert channels', function (): void {
    Queue::fake();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Up]);
    createCheckRecord($monitor, 500, '2026-11-27 11:55:00');
    $check = createCheckRecord($monitor, 500, '2026-11-27 12:00:00');

    applyStateUpdate($monitor, $check);

    Queue::assertNotPushed(SendAlertJob::class);
});
