<?php

use App\Actions\Monitors\UpdateMonitorStateAction;
use App\Enums\MonitorState;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

function act(Monitor $monitor, Check $check): void
{
    app(UpdateMonitorStateAction::class)->execute($monitor->refresh(), $check);
}

function makeCheck(Monitor $monitor, ?int $statusCode, string $checkedAt = '2026-11-27 12:00:00'): Check
{
    return $monitor->checks()->create([
        'status_code' => $statusCode,
        'response_time_ms' => $statusCode === null ? null : 100,
        'error' => $statusCode === null ? 'timeout' : null,
        'checked_at' => $checkedAt,
    ]);
}

it('transitions unknown + success to up with no incident', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    $check = makeCheck($monitor, 200);

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Up)
        ->and($monitor->incidents()->count())->toBe(0);
});

it('transitions unknown + failure to down with one open incident started at the check time', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    $check = makeCheck($monitor, 500, '2026-11-27 12:05:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Down);

    $incident = $monitor->incidents()->sole();
    expect($incident->resolved_at)->toBeNull()
        ->and($incident->started_at->toDateTimeString())->toBe('2026-11-27 12:05:00');
});

it('stays up when a single failure follows only successes', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Up]);
    makeCheck($monitor, 200, '2026-11-27 11:55:00');
    $check = makeCheck($monitor, 500, '2026-11-27 12:00:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Up)
        ->and($monitor->incidents()->count())->toBe(0);
});

it('transitions up to down after exactly two consecutive failures', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Up]);
    makeCheck($monitor, 200, '2026-11-27 11:50:00');
    makeCheck($monitor, 500, '2026-11-27 11:55:00');
    $check = makeCheck($monitor, 500, '2026-11-27 12:00:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Down);

    $incident = $monitor->incidents()->sole();
    expect($incident->resolved_at)->toBeNull()
        ->and($incident->started_at->toDateTimeString())->toBe('2026-11-27 12:00:00');
});

it('stays up when a success follows a single failure', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Up]);
    makeCheck($monitor, 500, '2026-11-27 11:55:00');
    $check = makeCheck($monitor, 200, '2026-11-27 12:00:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Up)
        ->and($monitor->incidents()->count())->toBe(0);
});

it('transitions down to up and resolves the open incident', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Down]);
    $incident = Incident::factory()->for($monitor)->open()->create([
        'started_at' => '2026-11-27 11:00:00',
    ]);
    $check = makeCheck($monitor, 200, '2026-11-27 12:12:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Up)
        ->and($incident->refresh()->resolved_at?->toDateTimeString())->toBe('2026-11-27 12:12:00');
});

it('stays down on a failure and leaves the incident alone', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Down]);
    $incident = Incident::factory()->for($monitor)->open()->create([
        'started_at' => '2026-11-27 11:00:00',
    ]);
    $check = makeCheck($monitor, 503, '2026-11-27 12:00:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Down)
        ->and($incident->refresh()->resolved_at)->toBeNull()
        ->and($monitor->incidents()->count())->toBe(1);
});

it('logs a warning when recovering with no open incident and does not throw', function (): void {
    Log::spy();
    $monitor = Monitor::factory()->create(['state' => MonitorState::Down]);
    $check = makeCheck($monitor, 200, '2026-11-27 12:00:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Up);
    Log::shouldHaveReceived('warning')->once();
});

it('counts 5xx as a failure', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    $check = makeCheck($monitor, 503);

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Down);
});

it('counts a null status_code as a failure', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    $check = makeCheck($monitor, null);

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Down);
});

it('maps Check::isFailure() to the right boolean for each status code', function (?int $statusCode, bool $expected): void {
    $check = new Check(['status_code' => $statusCode]);

    expect($check->isFailure())->toBe($expected);
})->with([
    '200 ok' => [200, false],
    '201 created' => [201, false],
    '301 redirect' => [301, false],
    '399 boundary' => [399, false],
    '400 client error' => [400, true],
    '404 not found' => [404, true],
    '500 server error' => [500, true],
    'null (no response)' => [null, true],
]);

it('writes no log and creates no incident on unknown to up', function (): void {
    Log::shouldReceive('warning')->never();
    Log::shouldReceive('info', 'error', 'notice', 'debug')->never();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    $check = makeCheck($monitor, 200);

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Up)
        ->and(Incident::count())->toBe(0);
});

it('does not query the incidents table on unknown to up', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    $check = makeCheck($monitor, 200);

    DB::flushQueryLog();
    DB::enableQueryLog();
    act($monitor, $check);
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    expect($monitor->refresh()->state)->toBe(MonitorState::Up)
        ->and($queries->filter(fn (string $sql) => str_contains($sql, 'incidents')))->toBeEmpty();
});

it('opens an incident on unknown to down without logging or resolving anything', function (): void {
    Log::shouldReceive('warning')->never();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Unknown]);
    $check = makeCheck($monitor, 500, '2026-11-27 12:05:00');

    act($monitor, $check);

    $incident = $monitor->incidents()->sole();

    expect($monitor->refresh()->state)->toBe(MonitorState::Down)
        ->and($incident->resolved_at)->toBeNull()
        ->and($incident->started_at->toDateTimeString())->toBe('2026-11-27 12:05:00');
});

it('resolves the open incident on down to up without logging a warning', function (): void {
    Log::shouldReceive('warning')->never();

    $monitor = Monitor::factory()->create(['state' => MonitorState::Down]);
    $incident = Incident::factory()->for($monitor)->open()->create([
        'started_at' => '2026-11-27 11:00:00',
    ]);
    $check = makeCheck($monitor, 200, '2026-11-27 12:12:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Up)
        ->and($incident->refresh()->resolved_at?->toDateTimeString())->toBe('2026-11-27 12:12:00');
});

it('logs exactly one warning with the monitor id when down to up finds no open incident', function (): void {
    $monitor = Monitor::factory()->create(['state' => MonitorState::Down]);
    Log::shouldReceive('warning')
        ->once()
        ->with(Mockery::type('string'), ['monitor_id' => $monitor->id]);
    $check = makeCheck($monitor, 200, '2026-11-27 12:00:00');

    act($monitor, $check);

    expect($monitor->refresh()->state)->toBe(MonitorState::Up)
        ->and(Incident::count())->toBe(0);
});
