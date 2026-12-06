<?php

use App\Enums\MonitorState;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Support\Carbon;

const INCIDENT_KEYS = ['id', 'started_at', 'resolved_at', 'duration_seconds'];

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('lists a monitors incidents paginated 50 per page, newest first', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();

    foreach (range(1, 55) as $i) {
        Incident::factory()->for($monitor)->create([
            'started_at' => Carbon::parse('2026-11-01 00:00:00')->addMinutes($i),
            'resolved_at' => Carbon::parse('2026-11-01 00:00:30')->addMinutes($i),
        ]);
    }

    $response = $this->getJson("/api/monitors/{$monitor->id}/incidents");

    $response->assertOk()->assertJsonStructure([
        'data' => ['*' => INCIDENT_KEYS],
        'links' => ['first', 'last', 'prev', 'next'],
        'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total'],
    ]);

    expect($response->json('data'))->toHaveCount(50)
        ->and($response->json('meta.per_page'))->toBe(50)
        ->and($response->json('meta.total'))->toBe(55)
        ->and($response->json('data.0.started_at'))->toBe('2026-11-01T00:55:00Z')
        ->and($response->json('data.49.started_at'))->toBe('2026-11-01T00:06:00Z');
});

it('exposes only the fields the contract defines, formatted with Z suffix', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();
    Incident::factory()->for($monitor)->create([
        'started_at' => '2026-11-27 11:00:00',
        'resolved_at' => '2026-11-27 11:12:00',
    ]);

    $response = $this->getJson("/api/monitors/{$monitor->id}/incidents");

    $response->assertOk();
    expect(array_keys($response->json('data.0')))->toBe(INCIDENT_KEYS)
        ->and($response->json('data.0.started_at'))->toBe('2026-11-27T11:00:00Z')
        ->and($response->json('data.0.resolved_at'))->toBe('2026-11-27T11:12:00Z');
});

it('reports duration_seconds as null while open and as resolved_at minus started_at otherwise', function (int $durationSeconds): void {
    $monitor = Monitor::factory()->for($this->user)->create();
    Incident::factory()->for($monitor)->create([
        'started_at' => '2026-11-27 11:00:00',
        'resolved_at' => Carbon::parse('2026-11-27 11:00:00')->addSeconds($durationSeconds),
    ]);
    Incident::factory()->for($monitor)->open()->create([
        'started_at' => '2026-11-27 12:00:00',
    ]);

    $response = $this->getJson("/api/monitors/{$monitor->id}/incidents");

    $response->assertOk();
    expect($response->json('data.0.resolved_at'))->toBeNull()
        ->and($response->json('data.0.duration_seconds'))->toBeNull()
        ->and($response->json('data.1.duration_seconds'))->toBe($durationSeconds);
})->with(['short' => 30, 'long' => 3600]);

it('returns 404 for another users monitor incidents', function (): void {
    $theirs = Monitor::factory()->for(User::factory())->create();
    Incident::factory()->for($theirs)->create();

    $this->getJson("/api/monitors/{$theirs->id}/incidents")->assertNotFound();
});

it('returns 404 for a nonexistent monitor', function (): void {
    $this->getJson('/api/monitors/999999/incidents')->assertNotFound();
});

it('requires authentication', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();
    $this->app['auth']->forgetGuards();
    auth()->logout();

    $this->getJson("/api/monitors/{$monitor->id}/incidents")->assertUnauthorized();
});

it('includes state on the MonitorResource', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create(['state' => MonitorState::Down]);

    $this->getJson("/api/monitors/{$monitor->id}")
        ->assertOk()
        ->assertJsonPath('data.state', 'down');
});
