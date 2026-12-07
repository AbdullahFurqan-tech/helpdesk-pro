<?php

namespace Tests\Feature\Authorization;

use App\Models\Role;

class RouteAccessTest extends AuthorizationTestCase
{
    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('tickets.index'))->assertRedirect(route('login'));
        $this->get(route('settings.roles'))->assertRedirect(route('login'));
    }

    public function test_deactivated_accounts_are_signed_out(): void
    {
        $customer = $this->userWithRole(Role::REQUESTER);
        $customer->forceFill(['is_active' => false])->save();

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_customers_are_blocked_from_staff_and_admin_screens(): void
    {
        $customer = $this->userWithRole(Role::REQUESTER);

        foreach ([
            'users.index',
            'users.create',
            'departments.create',
            'categories.create',
            'analytics.index',
            'audit.index',
            'settings.priorities',
            'settings.statuses',
            'settings.sla',
            'settings.tags',
            'settings.roles',
        ] as $route) {
            $this->actingAs($customer)->get(route($route))->assertForbidden();
        }
    }

    public function test_agents_reach_the_queue_but_not_administration(): void
    {
        $agent = $this->userWithRole(Role::AGENT);

        $this->actingAs($agent)->get(route('tickets.index'))->assertOk();
        $this->actingAs($agent)->get(route('tickets.create'))->assertOk();
        $this->actingAs($agent)->get(route('departments.index'))->assertOk();
        $this->actingAs($agent)->get(route('categories.index'))->assertOk();
        $this->actingAs($agent)->get(route('team.index'))->assertOk();

        foreach ([
            'users.index',
            'departments.create',
            'categories.create',
            'analytics.index',
            'audit.index',
            'settings.priorities',
            'settings.tags',
            'settings.roles',
        ] as $route) {
            $this->actingAs($agent)->get(route($route))->assertForbidden();
        }
    }

    public function test_administrators_reach_every_screen(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        foreach ([
            'dashboard',
            'tickets.index',
            'users.index',
            'departments.create',
            'categories.create',
            'analytics.index',
            'audit.index',
            'settings.priorities',
            'settings.statuses',
            'settings.sla',
            'settings.tags',
            'settings.roles',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_customer_history_stays_with_staff(): void
    {
        $agent = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);
        $other = $this->userWithRole(Role::REQUESTER);

        $this->actingAs($agent)->get(route('users.show', $other))->assertOk();
        $this->actingAs($customer)->get(route('users.show', $other))->assertForbidden();
    }
}
