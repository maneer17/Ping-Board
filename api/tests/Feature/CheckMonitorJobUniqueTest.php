<?php

use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use Illuminate\Bus\UniqueLock;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

it('implements ShouldBeUnique keyed by monitor id', function (): void {
    $monitor = Monitor::factory()->create();
    $job = new CheckMonitorJob($monitor);

    expect($job)->toBeInstanceOf(ShouldBeUnique::class)
        ->and($job->uniqueId())->toBe((string) $monitor->id)
        ->and($job->uniqueFor)->toBeGreaterThanOrEqual(30);
});

it('only enqueues one job when the same monitor is dispatched twice while the lock is held', function (): void {
    // Testing uses QUEUE_CONNECTION=sync, which would run each job to
    // completion (and release its unique lock) before the next dispatch —
    // never leaving the lock held. Queue::fake() stops jobs from actually
    // running so the lock acquired by the first dispatch stays held.
    Queue::fake();

    $monitor = Monitor::factory()->create();

    // dispatch() returns a PendingDispatch that acquires the unique lock and
    // pushes the job in its __destruct(); capturing the return value in a
    // variable would keep it alive and delay that until the test ends, so
    // the calls are left uncaptured to let each one destruct immediately.
    CheckMonitorJob::dispatch($monitor);
    CheckMonitorJob::dispatch($monitor);

    Queue::assertPushed(CheckMonitorJob::class, 1);

    $job = new CheckMonitorJob($monitor);
    $lock = Cache::lock(UniqueLock::getKey($job), 30);

    // The dispatch() calls above should have left the lock held by the first
    // job, so a fresh attempt to acquire it must fail until it's released.
    expect($lock->get())->toBeFalse();
});
