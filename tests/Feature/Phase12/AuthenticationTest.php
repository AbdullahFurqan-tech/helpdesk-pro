<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
|
| Who can sign in, how a session is created and ended, and how the login
| form resists guessing.
|
*/

beforeEach(function (): void {
    seedDesk();
});

it('signs a user in with the correct credentials', function (): void {
    $user = deskUser('requester');

    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password and leaves the visitor a guest', function (): void {
    $user = deskUser('agent');

    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'not-the-password')
        ->call('login')
        ->assertHasErrors('form.email')
        ->assertNoRedirect();

    $this->assertGuest();
});

it('rejects an email that does not exist', function (): void {
    Volt::test('pages.auth.login')
        ->set('form.email', 'nobody@example.test')
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasErrors('form.email');

    $this->assertGuest();
});

it('blocks further attempts after five wrong passwords', function (): void {
    $user = deskUser('requester');

    for ($attempt = 0; $attempt < 5; $attempt++) {
        Volt::test('pages.auth.login')
            ->set('form.email', $user->email)
            ->set('form.password', 'wrong-password')
            ->call('login')
            ->assertHasErrors('form.email');
    }

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login');

    expect($component->errors()->get('form.email')[0] ?? '')->toContain('Too many login attempts');
    $this->assertGuest();
});

it('logs out and ends the session', function (): void {
    $user = deskUser('requester');

    $this->actingAs($user)->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});

it('sends a signed-out visitor to the sign-in page', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/tickets')->assertRedirect('/login');
});

it('ends the session of an account that was deactivated', function (): void {
    $user = deskUser('agent', ['is_active' => false]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect('/login');

    $this->assertGuest();
});

it('stores passwords hashed, never in clear text', function (): void {
    $user = deskUser('requester');

    expect($user->password)->not->toBe('password')
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

it('creates only requester accounts through public registration', function (): void {
    Volt::test('pages.auth.register')
        ->set('name', 'Walk-in Customer')
        ->set('email', 'walk-in@example.test')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasNoErrors();

    $user = User::query()->where('email', 'walk-in@example.test')->firstOrFail();

    expect($user->role->name)->toBe('requester')
        ->and($user->canManageTickets())->toBeFalse();
});
