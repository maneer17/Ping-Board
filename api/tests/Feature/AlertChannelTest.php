<?php

use App\Models\AlertChannel;
use App\Models\Monitor;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->monitor = Monitor::factory()->for($this->user)->create();
    $this->actingAs($this->user);
});

// --- Index ---

it('lists alert channels for a monitor', function (): void {
    AlertChannel::factory()->for($this->monitor)->count(3)->create();

    $otherMonitor = Monitor::factory()->for($this->user)->create();
    AlertChannel::factory()->for($otherMonitor)->create();

    $this->getJson("/api/monitors/{$this->monitor->id}/alert-channels")
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure(['data' => [['id', 'type', 'target', 'is_active', 'created_at', 'updated_at']]]);
});

// --- Store ---

it('creates a webhook alert channel', function (): void {
    $this->postJson("/api/monitors/{$this->monitor->id}/alert-channels", [
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ])
        ->assertCreated()
        ->assertJsonPath('data.type', 'webhook')
        ->assertJsonPath('data.target', 'https://93.184.216.34/hook')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonStructure(['data' => ['id', 'type', 'target', 'is_active', 'created_at', 'updated_at']]);

    $this->assertDatabaseHas('alert_channels', [
        'monitor_id' => $this->monitor->id,
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);
});

it('creates an email alert channel', function (): void {
    $this->postJson("/api/monitors/{$this->monitor->id}/alert-channels", [
        'type' => 'email',
        'target' => 'alerts@example.com',
    ])
        ->assertCreated()
        ->assertJsonPath('data.type', 'email')
        ->assertJsonPath('data.target', 'alerts@example.com')
        ->assertJsonPath('data.is_active', true);
});

// --- Update ---

it('updates alert channel target', function (): void {
    $channel = AlertChannel::factory()->for($this->monitor)->create([
        'type' => 'email',
        'target' => 'old@example.com',
    ]);

    $this->patchJson("/api/monitors/{$this->monitor->id}/alert-channels/{$channel->id}", [
        'target' => 'new@example.com',
    ])
        ->assertOk()
        ->assertJsonPath('data.target', 'new@example.com');
});

it('updates webhook target with a new SSRF-safe URL', function (): void {
    $channel = AlertChannel::factory()->for($this->monitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/old',
    ]);

    $this->patchJson("/api/monitors/{$this->monitor->id}/alert-channels/{$channel->id}", [
        'target' => 'https://93.184.216.34/new',
    ])
        ->assertOk()
        ->assertJsonPath('data.target', 'https://93.184.216.34/new');
});

it('toggles is_active', function (): void {
    $channel = AlertChannel::factory()->for($this->monitor)->create(['is_active' => true]);

    $this->patchJson("/api/monitors/{$this->monitor->id}/alert-channels/{$channel->id}", [
        'is_active' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    expect($channel->fresh()->is_active)->toBeFalse();
});

// --- Destroy ---

it('deletes an alert channel', function (): void {
    $channel = AlertChannel::factory()->for($this->monitor)->create();

    $this->deleteJson("/api/monitors/{$this->monitor->id}/alert-channels/{$channel->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('alert_channels', ['id' => $channel->id]);
});

// --- 404-not-403 ---

it('returns 404 when accessing another users monitor alert channels', function (): void {
    $other = User::factory()->create();
    $otherMonitor = Monitor::factory()->for($other)->create();
    AlertChannel::factory()->for($otherMonitor)->create();

    $this->getJson("/api/monitors/{$otherMonitor->id}/alert-channels")
        ->assertNotFound();
});

it('returns 404 when modifying another users alert channel', function (): void {
    $other = User::factory()->create();
    $otherMonitor = Monitor::factory()->for($other)->create();
    $channel = AlertChannel::factory()->for($otherMonitor)->create();

    $this->patchJson("/api/monitors/{$otherMonitor->id}/alert-channels/{$channel->id}", [
        'is_active' => false,
    ])->assertNotFound();

    $this->deleteJson("/api/monitors/{$otherMonitor->id}/alert-channels/{$channel->id}")
        ->assertNotFound();
});

it('returns 404 when creating a channel on another users monitor', function (): void {
    $other = User::factory()->create();
    $otherMonitor = Monitor::factory()->for($other)->create();

    $this->postJson("/api/monitors/{$otherMonitor->id}/alert-channels", [
        'type' => 'email',
        'target' => 'hijack@example.com',
    ])->assertNotFound();

    $this->assertDatabaseMissing('alert_channels', ['target' => 'hijack@example.com']);
});

it('returns 404, not 422, when patching another users webhook channel with an email-shaped target, without leaking its real type', function (): void {
    $other = User::factory()->create();
    $otherMonitor = Monitor::factory()->for($other)->create();
    $channel = AlertChannel::factory()->for($otherMonitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);

    // A target shaped for the WRONG type (email-shaped, but the real channel is a
    // webhook) must still 404 — not 422 with a type-revealing validation message —
    // since the request shouldn't even learn the real channel exists, let alone its type.
    $this->patchJson("/api/monitors/{$otherMonitor->id}/alert-channels/{$channel->id}", [
        'target' => 'probe@example.com',
    ])->assertNotFound();
});

// --- Validation ---

it('rejects webhook with private IP', function (): void {
    $this->postJson("/api/monitors/{$this->monitor->id}/alert-channels", [
        'type' => 'webhook',
        'target' => 'http://127.0.0.1/hook',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('target');
});

it('rejects invalid email', function (): void {
    $this->postJson("/api/monitors/{$this->monitor->id}/alert-channels", [
        'type' => 'email',
        'target' => 'not-an-email',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('target');
});

it('rejects invalid type', function (): void {
    $this->postJson("/api/monitors/{$this->monitor->id}/alert-channels", [
        'type' => 'sms',
        'target' => 'whatever',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('type');
});

it('rejects updating a webhook channel target to a private IP', function (): void {
    $channel = AlertChannel::factory()->for($this->monitor)->create([
        'type' => 'webhook',
        'target' => 'https://93.184.216.34/hook',
    ]);

    $this->patchJson("/api/monitors/{$this->monitor->id}/alert-channels/{$channel->id}", [
        'target' => 'http://127.0.0.1/hook',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('target');
});

it('rejects updating an email channel target to an invalid email', function (): void {
    $channel = AlertChannel::factory()->for($this->monitor)->create([
        'type' => 'email',
        'target' => 'ok@example.com',
    ]);

    $this->patchJson("/api/monitors/{$this->monitor->id}/alert-channels/{$channel->id}", [
        'target' => 'not-an-email',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('target');
});

// --- Route param overflow ---

it('returns 404 for oversized alert channel id', function (): void {
    $this->patchJson("/api/monitors/{$this->monitor->id}/alert-channels/99999999999999999999", [
        'is_active' => false,
    ])->assertNotFound();
});

it('returns 404 for oversized monitor id on alert channels', function (): void {
    $this->getJson('/api/monitors/99999999999999999999/alert-channels')
        ->assertNotFound();
});

// --- Auth ---

it('requires authentication for all alert channel endpoints', function (): void {
    $this->app['auth']->forgetGuards();
    $this->app['auth']->shouldUse('web');
    auth()->logout();

    $this->getJson("/api/monitors/{$this->monitor->id}/alert-channels")->assertUnauthorized();
    $this->postJson("/api/monitors/{$this->monitor->id}/alert-channels")->assertUnauthorized();
    $this->patchJson("/api/monitors/{$this->monitor->id}/alert-channels/1")->assertUnauthorized();
    $this->deleteJson("/api/monitors/{$this->monitor->id}/alert-channels/1")->assertUnauthorized();
});
