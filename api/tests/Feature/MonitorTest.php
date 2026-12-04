<?php

use App\Models\Monitor;
use App\Models\User;
use Illuminate\Support\Carbon;

const MONITOR_KEYS = [
    'id',
    'name',
    'url',
    'interval_minutes',
    'expected_status',
    'is_public',
    'state',
    'consecutive_failures',
    'last_checked_at',
    'next_check_at',
    'created_at',
    'updated_at',
];

function validMonitorPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Main site',
        'url' => 'https://93.184.216.34/health',
        'interval_minutes' => 5,
    ], $overrides);
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('creates a monitor with defaults and the exact contract shape', function (): void {
    Carbon::setTestNow('2026-11-27 12:00:00');

    $response = $this->postJson('/api/monitors', validMonitorPayload());

    $response->assertStatus(201);
    expect(array_keys($response->json('data')))->toBe(MONITOR_KEYS);

    $response->assertJsonPath('data.name', 'Main site')
        ->assertJsonPath('data.url', 'https://93.184.216.34/health')
        ->assertJsonPath('data.interval_minutes', 5)
        ->assertJsonPath('data.expected_status', 200)
        ->assertJsonPath('data.is_public', false)
        ->assertJsonPath('data.state', 'unknown')
        ->assertJsonPath('data.consecutive_failures', 0)
        ->assertJsonPath('data.last_checked_at', null)
        ->assertJsonPath('data.next_check_at', '2026-11-27T12:00:00Z')
        ->assertJsonPath('data.created_at', '2026-11-27T12:00:00Z')
        ->assertJsonPath('data.updated_at', '2026-11-27T12:00:00Z');

    $this->assertDatabaseHas('monitors', [
        'id' => $response->json('data.id'),
        'user_id' => $this->user->id,
        'name' => 'Main site',
    ]);
});

it('accepts optional expected_status and is_public on create', function (): void {
    $this->postJson('/api/monitors', validMonitorPayload([
        'expected_status' => 301,
        'is_public' => true,
    ]))
        ->assertStatus(201)
        ->assertJsonPath('data.expected_status', 301)
        ->assertJsonPath('data.is_public', true);
});

it('shows a monitor', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create(['name' => 'Shown']);

    $response = $this->getJson("/api/monitors/{$monitor->id}");

    $response->assertOk()->assertJsonPath('data.id', $monitor->id)
        ->assertJsonPath('data.name', 'Shown');
    expect(array_keys($response->json('data')))->toBe(MONITOR_KEYS);
});

it('updates a monitor partially and leaves other fields alone', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create([
        'name' => 'Before',
        'url' => 'https://93.184.216.34/before',
        'interval_minutes' => 10,
        'is_public' => false,
    ]);

    $response = $this->patchJson("/api/monitors/{$monitor->id}", [
        'name' => 'After',
        'is_public' => true,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.id', $monitor->id)
        ->assertJsonPath('data.name', 'After')
        ->assertJsonPath('data.is_public', true)
        ->assertJsonPath('data.url', 'https://93.184.216.34/before')
        ->assertJsonPath('data.interval_minutes', 10);
    expect(array_keys($response->json('data')))->toBe(MONITOR_KEYS);

    $this->assertDatabaseHas('monitors', ['id' => $monitor->id, 'name' => 'After', 'is_public' => true]);
});

it('deletes a monitor', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();

    $this->deleteJson("/api/monitors/{$monitor->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('monitors', ['id' => $monitor->id]);
    $this->getJson("/api/monitors/{$monitor->id}")->assertNotFound();
});

it('returns 404 for a monitor that does not exist or has a non-numeric id', function (): void {
    $this->getJson('/api/monitors/999999')->assertNotFound();
    $this->getJson('/api/monitors/abc')->assertNotFound();
    $this->getJson('/api/monitors/99999999999999999999')->assertNotFound();
    $this->patchJson('/api/monitors/99999999999999999999', ['name' => 'x'])->assertNotFound();
    $this->deleteJson('/api/monitors/99999999999999999999')->assertNotFound();
});

it('ignores fields a client must not set on create and update', function (): void {
    $other = User::factory()->create();

    $created = $this->postJson('/api/monitors', validMonitorPayload([
        'user_id' => $other->id,
        'state' => 'down',
        'consecutive_failures' => 5,
        'last_checked_at' => '2020-01-01T00:00:00Z',
    ]))->assertStatus(201)
        ->assertJsonPath('data.state', 'unknown')
        ->assertJsonPath('data.consecutive_failures', 0)
        ->assertJsonPath('data.last_checked_at', null);

    $this->assertDatabaseHas('monitors', ['id' => $created->json('data.id'), 'user_id' => $this->user->id]);

    $this->patchJson('/api/monitors/'.$created->json('data.id'), [
        'user_id' => $other->id,
        'state' => 'down',
        'consecutive_failures' => 5,
    ])->assertOk()
        ->assertJsonPath('data.state', 'unknown')
        ->assertJsonPath('data.consecutive_failures', 0);

    $this->assertDatabaseHas('monitors', ['id' => $created->json('data.id'), 'user_id' => $this->user->id]);
});

it('rejects invalid values on update', function (array $payload, string $field): void {
    $monitor = Monitor::factory()->for($this->user)->create(['interval_minutes' => 5, 'name' => 'Keep']);

    $this->patchJson("/api/monitors/{$monitor->id}", $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors([$field]);

    $this->assertDatabaseHas('monitors', ['id' => $monitor->id, 'interval_minutes' => 5, 'name' => 'Keep']);
})->with([
    'interval out of set' => [['interval_minutes' => 7], 'interval_minutes'],
    'null name' => [['name' => null], 'name'],
    'status out of range' => [['expected_status' => 700], 'expected_status'],
]);

it('lists monitors paginated 20 per page, newest first', function (): void {
    foreach (range(1, 25) as $i) {
        Monitor::factory()->for($this->user)->create([
            'name' => "Monitor {$i}",
            'created_at' => Carbon::parse('2026-11-01 00:00:00')->addMinutes($i),
        ]);
    }

    $page1 = $this->getJson('/api/monitors');

    $page1->assertOk()->assertJsonStructure([
        'data' => ['*' => MONITOR_KEYS],
        'links' => ['first', 'last', 'prev', 'next'],
        'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total'],
    ]);
    expect($page1->json('data'))->toHaveCount(20)
        ->and($page1->json('meta.per_page'))->toBe(20)
        ->and($page1->json('meta.total'))->toBe(25)
        ->and($page1->json('meta.last_page'))->toBe(2)
        ->and($page1->json('data.0.name'))->toBe('Monitor 25')
        ->and($page1->json('data.19.name'))->toBe('Monitor 6');

    $page2 = $this->getJson('/api/monitors?page=2');

    expect($page2->json('data'))->toHaveCount(5)
        ->and($page2->json('data.0.name'))->toBe('Monitor 5')
        ->and($page2->json('data.4.name'))->toBe('Monitor 1');
});

it('only lists the authenticated users monitors', function (): void {
    Monitor::factory()->for($this->user)->create(['name' => 'Mine']);
    Monitor::factory()->for(User::factory())->create(['name' => 'Theirs']);

    $response = $this->getJson('/api/monitors');

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.name'))->toBe('Mine')
        ->and($response->json('meta.total'))->toBe(1);
});

it('returns 404 when viewing, updating or deleting another users monitor', function (): void {
    $theirs = Monitor::factory()->for(User::factory())->create(['name' => 'Theirs']);

    $this->getJson("/api/monitors/{$theirs->id}")->assertNotFound();
    $this->patchJson("/api/monitors/{$theirs->id}", ['name' => 'Hijacked'])->assertNotFound();
    $this->deleteJson("/api/monitors/{$theirs->id}")->assertNotFound();

    $this->assertDatabaseHas('monitors', ['id' => $theirs->id, 'name' => 'Theirs']);
});

it('requires authentication on every monitor endpoint', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();
    $this->app['auth']->forgetGuards();
    $this->app['auth']->shouldUse('web');
    auth()->logout();

    $this->getJson('/api/monitors')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
    $this->postJson('/api/monitors', validMonitorPayload())->assertUnauthorized();
    $this->getJson("/api/monitors/{$monitor->id}")->assertUnauthorized();
    $this->patchJson("/api/monitors/{$monitor->id}", ['name' => 'x'])->assertUnauthorized();
    $this->deleteJson("/api/monitors/{$monitor->id}")->assertUnauthorized();
});

it('rejects a non-http(s) url', function (string $url): void {
    $response = $this->postJson('/api/monitors', validMonitorPayload(['url' => $url]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['url']);

    expect($response->json('errors.url.0'))->toBe('The url must be a valid http or https URL.');

    $this->assertDatabaseCount('monitors', 0);
})->with([
    'ftp' => 'ftp://93.184.216.34/file',
    'javascript' => 'javascript:alert(1)',
    'file' => 'file:///etc/passwd',
    'no scheme' => '93.184.216.34',
    'not a url' => 'not a url',
]);

it('rejects a url whose host is loopback, private or link-local', function (string $url): void {
    $response = $this->postJson('/api/monitors', validMonitorPayload(['url' => $url]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['url']);

    expect($response->json('errors.url.0'))
        ->toBe('The url must not point to a private, loopback or link-local address.');

    $this->assertDatabaseCount('monitors', 0);
})->with([
    'ipv4 loopback' => 'http://127.0.0.1',
    'localhost name' => 'http://localhost',
    'ipv4 10/8' => 'http://10.0.0.5',
    'ipv4 192.168/16' => 'http://192.168.1.1',
    'ipv4 172.16/12' => 'http://172.16.0.1',
    'link-local metadata' => 'http://169.254.169.254/latest/meta-data',
    'unspecified' => 'http://0.0.0.0',
    'ipv6 loopback' => 'http://[::1]',
    'ipv4-mapped ipv6 loopback' => 'http://[::ffff:127.0.0.1]',
    'cgnat 100.64/10' => 'http://100.64.0.1',
    'benchmarking 198.18/15' => 'http://198.18.0.1',
    'ietf 192.0.0/24' => 'http://192.0.0.1',
    'test-net 192.0.2/24' => 'http://192.0.2.1',
    'ipv4 multicast' => 'http://224.0.0.1',
    'ipv6 multicast' => 'http://[ff02::1]',
    'ipv6 unique local' => 'http://[fc00::1]',
    'ipv6 link-local' => 'http://[fe80::1]',
    'ipv6 site-local' => 'http://[fec0::1]',
    'ipv6 discard prefix' => 'http://[100::1]',
    'ipv6 documentation' => 'http://[2001:db8::1]',
    'ipv4-mapped cgnat' => 'http://[::ffff:100.64.0.1]',
    'nat64 wrapping loopback' => 'http://[64:ff9b::7f00:1]',
    '6to4 wrapping loopback' => 'http://[2002:7f00:1::]',
]);

it('rejects a url whose host cannot be resolved', function (): void {
    $response = $this->postJson('/api/monitors', validMonitorPayload(['url' => 'http://does-not-exist.invalid']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['url']);

    expect($response->json('errors.url.0'))->toBe('The url host could not be resolved.');
});

it('rejects a private url when updating too', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create(['url' => 'https://93.184.216.34/ok']);

    $this->patchJson("/api/monitors/{$monitor->id}", ['url' => 'http://127.0.0.1/admin'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['url']);

    $this->assertDatabaseHas('monitors', ['id' => $monitor->id, 'url' => 'https://93.184.216.34/ok']);
});

it('rejects an interval_minutes outside 1, 5 and 10', function (mixed $interval): void {
    $this->postJson('/api/monitors', validMonitorPayload(['interval_minutes' => $interval]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['interval_minutes']);
})->with([0, 2, 15, 60, 'abc', null]);

it('accepts interval_minutes of 1, 5 and 10', function (int $interval): void {
    $this->postJson('/api/monitors', validMonitorPayload(['interval_minutes' => $interval]))
        ->assertStatus(201)
        ->assertJsonPath('data.interval_minutes', $interval);
})->with([1, 5, 10]);

it('validates the other monitor fields', function (): void {
    $this->postJson('/api/monitors', [
        'name' => str_repeat('a', 101),
        'url' => 'https://93.184.216.34/'.str_repeat('a', 2048),
        'interval_minutes' => 5,
        'expected_status' => 99,
        'is_public' => 'maybe',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'url', 'expected_status', 'is_public']);

    $this->postJson('/api/monitors', validMonitorPayload(['expected_status' => 600]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['expected_status']);

    $this->postJson('/api/monitors', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'url', 'interval_minutes']);
});

it('denies the policy for another users monitor and allows it for the owner', function (): void {
    $mine = Monitor::factory()->for($this->user)->create();
    $theirs = Monitor::factory()->for(User::factory())->create();

    foreach (['view', 'update', 'delete'] as $ability) {
        expect($this->user->can($ability, $mine))->toBeTrue()
            ->and($this->user->can($ability, $theirs))->toBeFalse();
    }
});

it('throttles monitor create and update to 30 requests per minute', function (): void {
    $monitor = Monitor::factory()->for($this->user)->create();

    foreach (range(1, 30) as $attempt) {
        $this->postJson('/api/monitors', validMonitorPayload(['name' => "Monitor {$attempt}"]))
            ->assertStatus(201);
    }

    $this->postJson('/api/monitors', validMonitorPayload())
        ->assertStatus(429)
        ->assertExactJson(['message' => 'Too Many Attempts.'])
        ->assertHeader('Retry-After');

    $this->patchJson("/api/monitors/{$monitor->id}", ['name' => 'Renamed'])
        ->assertStatus(429)
        ->assertExactJson(['message' => 'Too Many Attempts.']);

    $this->assertDatabaseCount('monitors', 31);
    $this->getJson('/api/monitors')->assertOk();
    $this->getJson("/api/monitors/{$monitor->id}")->assertOk();
    $this->deleteJson("/api/monitors/{$monitor->id}")->assertNoContent();
});

it('does not share the create and update throttle across users', function (): void {
    foreach (range(1, 30) as $attempt) {
        $this->postJson('/api/monitors', validMonitorPayload())->assertStatus(201);
    }

    $this->postJson('/api/monitors', validMonitorPayload())->assertStatus(429);

    $this->actingAs(User::factory()->create())
        ->postJson('/api/monitors', validMonitorPayload())
        ->assertStatus(201);
});

it('stops validating the url after it is too long, so the host check never runs', function (): void {
    $tooLongPrivateUrl = 'http://127.0.0.1/'.str_repeat('a', 2048);
    $monitor = Monitor::factory()->for($this->user)->create();

    $create = $this->postJson('/api/monitors', validMonitorPayload(['url' => $tooLongPrivateUrl]))
        ->assertStatus(422);
    $update = $this->patchJson("/api/monitors/{$monitor->id}", ['url' => $tooLongPrivateUrl])
        ->assertStatus(422);

    foreach ([$create, $update] as $response) {
        expect($response->json('errors.url'))->toHaveCount(1)
            ->and($response->json('errors.url.0'))->toContain('2048');
    }
});
