<?php

use App\Jobs\CheckMonitorJob;
use App\Models\Check;
use App\Models\Monitor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

it('dispatches exactly the due monitors by id', function (): void {
    Queue::fake();
    $now = Carbon::parse('2026-12-06 12:00:00');
    Carbon::setTestNow($now);

    $due = Monitor::factory()->create(['interval_minutes' => 1]);
    Check::factory()->for($due)->create(['checked_at' => $now->copy()->subSeconds(90)]);

    $notDue = Monitor::factory()->create(['interval_minutes' => 10]);
    Check::factory()->for($notDue)->create(['checked_at' => $now->copy()->subMinutes(2)]);

    $this->artisan('monitors:dispatch-due')->assertSuccessful();

    Queue::assertPushed(CheckMonitorJob::class, 1);
    Queue::assertPushed(function (CheckMonitorJob $job) use ($due) {
        return $job->monitor->id === $due->id;
    });
});

it('prints the dispatched count', function (): void {
    Queue::fake();
    $now = Carbon::parse('2026-12-06 12:00:00');
    Carbon::setTestNow($now);

    Monitor::factory()->count(3)->create(['interval_minutes' => 5]);

    $this->artisan('monitors:dispatch-due')
        ->expectsOutputToContain('3')
        ->assertSuccessful();
});

it('issues at most 3 queries total with 100 seeded monitors', function (): void {
    Queue::fake();
    $now = Carbon::parse('2026-12-06 12:00:00');
    Carbon::setTestNow($now);

    Monitor::factory()->count(100)->create(['interval_minutes' => 1])->each(function (Monitor $monitor) use ($now) {
        Check::factory()->for($monitor)->create(['checked_at' => $now->copy()->subMinutes(5)]);
    });

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->artisan('monitors:dispatch-due')->assertSuccessful();
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCount)->toBeLessThanOrEqual(3);
    Queue::assertPushed(CheckMonitorJob::class, 100);
});
