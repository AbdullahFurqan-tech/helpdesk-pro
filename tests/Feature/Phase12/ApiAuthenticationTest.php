<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| API authentication
|--------------------------------------------------------------------------
*/

beforeEach(function (): void {
    seedDesk();

    $this->category = deskCategory();
    $this->admin = deskUser('admin');
});

it('rejects a request with no token', function (): void {
    $this->getJson('/api/v1/tickets')
        ->assertStatus(401)
        ->assertJsonPath('message', 'Unauthenticated.');
});

it('accepts a valid bearer token', function (): void {
    $token = $this->admin->createToken('phase-12')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/tickets')
        ->assertOk();
});

it('rejects a made-up token', function (): void {
    $this->withToken('1|not-a-real-token')
        ->getJson('/api/v1/tickets')
        ->assertStatus(401);
});

it('rejects a token after it was revoked', function (): void {
    $token = $this->admin->createToken('phase-12');

    $token->accessToken->delete();

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/tickets')
        ->assertStatus(401);
});

it('rejects an expired token', function (): void {
    $token = $this->admin->createToken('phase-12');

    $token->accessToken->forceFill([
        'created_at' => now()->subMinutes((int) config('sanctum.expiration') + 5),
    ])->save();

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/tickets')
        ->assertStatus(401);
});

it('does not need a csrf token for a write request', function (): void {
    // No session, no CSRF cookie: the API group is outside the web middleware.
    $this->postJson('/api/v1/tickets', [])
        ->assertStatus(401);
});

it('cuts off a deactivated account and deletes its token', function (): void {
    $token = $this->admin->createToken('phase-12');

    $this->admin->forceFill(['is_active' => false])->save();

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/tickets')
        ->assertStatus(403);

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('scopes a token to the user who created it', function (): void {
    $requester = deskUser('requester');
    $other = deskUser('requester');

    $mine = deskTicket($requester, $this->category, ['subject' => 'My api ticket']);
    $theirs = deskTicket($other, $this->category, ['subject' => 'Their api ticket']);

    $this->withToken($requester->createToken('phase-12')->plainTextToken)
        ->getJson('/api/v1/tickets')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $mine->id);

    expect($theirs->id)->not->toBe($mine->id);
});

it('exposes no public token endpoint', function (): void {
    // A token can only be issued server side; there is no login-for-token route.
    $this->postJson('/api/v1/tokens', ['email' => 'x@example.test', 'password' => 'password'])
        ->assertNotFound();

    expect(User::query()->where('email', 'x@example.test')->exists())->toBeFalse();
});
