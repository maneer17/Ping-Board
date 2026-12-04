<?php

use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->withHeaders(['Origin' => 'http://localhost']);
});

it('formats the user created_at as UTC with a Z suffix per docs/api.md', function (): void {
    Carbon::setTestNow('2026-11-27 12:00:00');

    $this->postJson('/api/register', [
        'name' => 'Maneer',
        'email' => 'maneer@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertStatus(201)
        ->assertJsonPath('data.created_at', '2026-11-27T12:00:00Z');
});

it('registers a new user', function (): void {
    $response = $this->postJson('/api/register', [
        'name' => 'Maneer',
        'email' => 'maneer@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'data' => ['id', 'name', 'email', 'status_slug', 'status_title', 'created_at'],
        ])
        ->assertJsonPath('data.name', 'Maneer')
        ->assertJsonPath('data.email', 'maneer@example.com')
        ->assertJsonMissing(['password']);

    $this->assertDatabaseHas('users', ['email' => 'maneer@example.com']);
    $this->assertAuthenticated();

    $slug = $response->json('data.status_slug');
    expect($slug)->toStartWith('maneer-');
    expect(strlen($slug))->toBe(strlen('maneer-') + 6);

    expect($response->json('data.status_title'))->toBe("Maneer's services");
});

it('rejects duplicate email on register', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->postJson('/api/register', [
        'name' => 'Another',
        'email' => 'taken@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

it('logs in an existing user', function (): void {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'password',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'password',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => ['id', 'name', 'email', 'status_slug', 'status_title', 'created_at'],
        ])
        ->assertJsonPath('data.id', $user->id);

    $this->assertAuthenticated();
});

it('returns 422 with generic message for wrong password', function (): void {
    User::factory()->create([
        'email' => 'wrong@example.com',
        'password' => 'password',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'wrong@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    $nonExistentResponse = $this->postJson('/api/login', [
        'email' => 'doesnotexist@example.com',
        'password' => 'whatever',
    ]);

    $nonExistentResponse->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    expect($response->json('errors.email.0'))
        ->toBe($nonExistentResponse->json('errors.email.0'));
});

it('returns the same error for nonexistent email as for wrong password', function (): void {
    User::factory()->create([
        'email' => 'exists@example.com',
        'password' => 'password',
    ]);

    $wrongPassword = $this->postJson('/api/login', [
        'email' => 'exists@example.com',
        'password' => 'wrong-password',
    ]);

    $noSuchEmail = $this->postJson('/api/login', [
        'email' => 'nosuch@example.com',
        'password' => 'whatever',
    ]);

    $wrongPassword->assertStatus(422);
    $noSuchEmail->assertStatus(422);

    expect($noSuchEmail->json('message'))->toBe($wrongPassword->json('message'));
    expect($noSuchEmail->json('errors'))->toBe($wrongPassword->json('errors'));
});

it('logs out and invalidates the session', function (): void {
    User::factory()->create([
        'email' => 'logout@example.com',
        'password' => 'password',
    ]);

    $this->postJson('/api/login', [
        'email' => 'logout@example.com',
        'password' => 'password',
    ])->assertStatus(200);

    $this->postJson('/api/logout')
        ->assertStatus(204)
        ->assertNoContent();

    $this->app['auth']->forgetGuards();

    $this->getJson('/api/user')
        ->assertStatus(401);
});

it('returns 401 for unauthenticated access to /api/user', function (): void {
    $this->getJson('/api/user')
        ->assertStatus(401)
        ->assertJson(['message' => 'Unauthenticated.']);
});

it('gives two same-named users different status_slug values', function (): void {
    $response1 = $this->postJson('/api/register', [
        'name' => 'Same Name',
        'email' => 'first@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    // Log out so we can register a second user
    $this->postJson('/api/logout');

    $response2 = $this->postJson('/api/register', [
        'name' => 'Same Name',
        'email' => 'second@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $slug1 = $response1->json('data.status_slug');
    $slug2 = $response2->json('data.status_slug');

    expect($slug1)->toStartWith('same-name-');
    expect($slug2)->toStartWith('same-name-');
    expect($slug1)->not->toBe($slug2);
});
