<?php

use App\Models\Check;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Support\Carbon;

const CHECK_KEYS = ['id', 'status_code', 'response_time_ms', 'error', 'checked_at'];

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('lists a monitors checks paginated 50 per page, newest first', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();

    foreach (range(1, 55) as $i) {
        Check::factory()->for($monitor)->create([
            'status_code' => 200,
            'checked_at' => Carbon::parse('2026-11-01 00:00:00')->addMinutes($i),
        ]);
    }

    $response = $this->getJson("/api/monitors/{$monitor->id}/checks");

    $response->assertOk()->assertJsonStructure([
        'data' => ['*' => CHECK_KEYS],
        'links' => ['first', 'last', 'prev', 'next'],
        'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total'],
    ]);

    expect($response->json('data'))->toHaveCount(50)
        ->and($response->json('meta.per_page'))->toBe(50)
        ->and($response->json('meta.total'))->toBe(55)
        ->and($response->json('data.0.checked_at'))->toBe('2026-11-01T00:55:00Z')
        ->and($response->json('data.49.checked_at'))->toBe('2026-11-01T00:06:00Z');
});

it('formats checked_at with a Z suffix and returns null status/error fields correctly', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();
    Carbon::setTestNow('2026-11-27 12:05:00');

    Check::factory()->for($monitor)->create([
        'status_code' => null,
        'response_time_ms' => null,
        'error' => 'Connection timed out',
        'checked_at' => now(),
    ]);

    $response = $this->getJson("/api/monitors/{$monitor->id}/checks");

    $response->assertOk()
        ->assertJsonPath('data.0.status_code', null)
        ->assertJsonPath('data.0.response_time_ms', null)
        ->assertJsonPath('data.0.error', 'Connection timed out')
        ->assertJsonPath('data.0.checked_at', '2026-11-27T12:05:00Z');
});

it('returns 404 for another users monitor checks', function (): void {
    $theirs = Monitor::factory()->for(User::factory())->create();
    Check::factory()->for($theirs)->create();

    $this->getJson("/api/monitors/{$theirs->id}/checks")->assertNotFound();
});

it('returns 404 for a nonexistent monitor', function (): void {
    $this->getJson('/api/monitors/999999/checks')->assertNotFound();
});

it('requires authentication', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();
    $this->app['auth']->forgetGuards();
    auth()->logout();

    $this->getJson("/api/monitors/{$monitor->id}/checks")->assertUnauthorized();
});
