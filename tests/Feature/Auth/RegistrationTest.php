<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSeeVolt('pages.auth.register');
    }

    public function test_new_users_can_register(): void
    {
        $component = Volt::test('pages.auth.register')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password');

        $component->call('register');

        $component->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $user = \App\Models\User::query()->firstWhere('email', 'test@example.com');

        $this->assertSame(\App\Models\Role::REQUESTER, $user->role?->name);
    }

    public function test_new_agents_can_register_and_get_the_agent_role(): void
    {
        $component = Volt::test('pages.auth.register')
            ->set('name', 'Support Agent')
            ->set('email', 'agent@example.com')
            ->set('role', \App\Models\Role::AGENT)
            ->set('password', 'password')
            ->set('password_confirmation', 'password');

        $component->call('register');

        $component->assertRedirect(route('dashboard', absolute: false));

        $user = \App\Models\User::query()->firstWhere('email', 'agent@example.com');

        $this->assertSame(\App\Models\Role::AGENT, $user->role?->name);
        $this->assertTrue($user->canManageTickets());
    }

    public function test_registration_rejects_the_admin_role(): void
    {
        $component = Volt::test('pages.auth.register')
            ->set('name', 'Sneaky User')
            ->set('email', 'sneaky@example.com')
            ->set('role', \App\Models\Role::ADMIN)
            ->set('password', 'password')
            ->set('password_confirmation', 'password');

        $component->call('register');

        $component->assertHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }
}
