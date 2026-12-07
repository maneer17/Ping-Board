<?php

use App\Models\Check;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

function dueIds(Carbon $asOf): array
{
    return Monitor::due($asOf)->pluck('id')->sort()->values()->all();
}

it('includes a never-checked monitor', function (): void {
    $now = Carbon::parse('2026-12-06 12:00:00');
    $monitor = Monitor::factory()->create(['interval_minutes' => 5]);

    expect(dueIds($now))->toContain($monitor->id);
});

it('excludes an interval-1 monitor checked 30 seconds ago', function (): void {
    $now = Carbon::parse('2026-12-06 12:00:00');
    $monitor = Monitor::factory()->create(['interval_minutes' => 1]);
    Check::factory()->for($monitor)->create(['checked_at' => $now->copy()->subSeconds(30)]);

    expect(dueIds($now))->not->toContain($monitor->id);
});

it('includes an interval-1 monitor checked exactly 60 seconds ago', function (): void {
    $now = Carbon::parse('2026-12-06 12:00:00');
    $monitor = Monitor::factory()->create(['interval_minutes' => 1]);
    Check::factory()->for($monitor)->create(['checked_at' => $now->copy()->subSeconds(60)]);

    expect(dueIds($now))->toContain($monitor->id);
});

it('includes an interval-1 monitor checked 61 seconds ago', function (): void {
    $now = Carbon::parse('2026-12-06 12:00:00');
    $monitor = Monitor::factory()->create(['interval_minutes' => 1]);
    Check::factory()->for($monitor)->create(['checked_at' => $now->copy()->subSeconds(61)]);

    expect(dueIds($now))->toContain($monitor->id);
});

it('excludes an interval-5 monitor checked 4 minutes ago', function (): void {
    $now = Carbon::parse('2026-12-06 12:00:00');
    $monitor = Monitor::factory()->create(['interval_minutes' => 5]);
    Check::factory()->for($monitor)->create(['checked_at' => $now->copy()->subMinutes(4)]);

    expect(dueIds($now))->not->toContain($monitor->id);
});

it('includes an interval-5 monitor checked exactly 5 minutes ago', function (): void {
    $now = Carbon::parse('2026-12-06 12:00:00');
    $monitor = Monitor::factory()->create(['interval_minutes' => 5]);
    Check::factory()->for($monitor)->create(['checked_at' => $now->copy()->subMinutes(5)]);

    expect(dueIds($now))->toContain($monitor->id);
});

it('only considers the latest check, not an old failure', function (): void {
    $now = Carbon::parse('2026-12-06 12:00:00');
    $monitor = Monitor::factory()->create(['interval_minutes' => 1]);
    Check::factory()->for($monitor)->create([
        'status_code' => 500,
        'checked_at' => $now->copy()->subMinutes(10),
    ]);
    Check::factory()->for($monitor)->create([
        'status_code' => 200,
        'checked_at' => $now->copy()->subSeconds(10),
    ]);

    expect(dueIds($now))->not->toContain($monitor->id);
});

it('works for an arbitrary interval not in the current 1/5/10 validation set', function (): void {
    $now = Carbon::parse('2026-12-06 12:00:00');

    $monitorId = DB::table('monitors')->insertGetId([
        'user_id' => User::factory()->create()->id,
        'name' => 'Odd interval',
        'url' => 'https://93.184.216.34/x',
        'interval_minutes' => 3,
        'expected_status' => 200,
        'is_public' => false,
        'state' => 'unknown',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('checks')->insert([
        'monitor_id' => $monitorId,
        'status_code' => 200,
        'response_time_ms' => 50,
        'error' => null,
        'checked_at' => $now->copy()->subMinutes(3),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    expect(dueIds($now))->toContain($monitorId);
});

it('builds the due scope in a small constant number of queries regardless of monitor count', function (): void {
    Monitor::factory()->count(100)->create(['interval_minutes' => 5])->each(function (Monitor $monitor) {
        Check::factory()->for($monitor)->create(['checked_at' => now()->subMinutes(6)]);
    });

    DB::flushQueryLog();
    DB::enableQueryLog();
    $result = Monitor::due(Carbon::now())->get();
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($result)->toHaveCount(100)
        ->and($queryCount)->toBeLessThanOrEqual(3);
});
