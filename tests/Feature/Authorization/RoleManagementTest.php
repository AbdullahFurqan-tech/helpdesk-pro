<?php

namespace Tests\Feature\Authorization;

use App\Enums\Permission;
use App\Enums\TicketStatus;
use App\Models\Role;

class RoleManagementTest extends AuthorizationTestCase
{
    public function test_administrators_reach_the_permission_matrix(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)
            ->get(route('settings.roles'))
            ->assertOk()
            ->assertSee('Roles &amp; permissions', false)
            ->assertSee('Support Agent')
            ->assertSee(Permission::AssignTickets->value);
    }

    public function test_agents_and_customers_cannot_manage_roles(): void
    {
        $agent = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);
        $agentRole = Role::query()->where('name', Role::AGENT)->firstOrFail();

        $this->actingAs($agent)->get(route('settings.roles'))->assertForbidden();
        $this->actingAs($customer)->get(route('settings.roles'))->assertForbidden();

        $this->actingAs($agent)
            ->patch(route('settings.roles.update', $agentRole), ['permissions' => []])
            ->assertForbidden();
    }

    public function test_revoking_a_permission_takes_effect_immediately(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $agentRole = Role::query()->where('name', Role::AGENT)->firstOrFail();

        $remaining = array_values(array_filter(
            $agentRole->permissionNames(),
            fn (string $name) => $name !== Permission::ChangeTicketStatus->value,
        ));

        $this->actingAs($admin)
            ->patch(route('settings.roles.update', $agentRole), ['permissions' => $remaining])
            ->assertRedirect();

        $this->assertFalse($agentRole->fresh()->hasPermission(Permission::ChangeTicketStatus));

        $agent = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);
        $ticket = $this->ticketFor($customer);

        $this->actingAs($agent)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::InProgress->value])
            ->assertForbidden();

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'role.updated']);

        // Granting it back restores the capability.
        $this->actingAs($admin)
            ->patch(route('settings.roles.update', $agentRole), ['permissions' => [...$remaining, Permission::ChangeTicketStatus->value]])
            ->assertRedirect();

        // A real request hydrates the role afresh; the test instance has it cached.
        $agent->refresh();

        $this->actingAs($agent)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::InProgress->value])
            ->assertRedirect();

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
    }

    public function test_the_administrator_role_cannot_be_edited(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $adminRole = Role::query()->where('name', Role::ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('settings.roles.update', $adminRole), ['permissions' => []])
            ->assertForbidden();

        $this->assertTrue($adminRole->fresh()->hasPermission(Permission::ManageUsers));
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_unknown_permissions_are_rejected(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $agentRole = Role::query()->where('name', Role::AGENT)->firstOrFail();

        $this->actingAs($admin)
            ->from(route('settings.roles'))
            ->patch(route('settings.roles.update', $agentRole), ['permissions' => ['tickets.destroy']])
            ->assertSessionHasErrors('permissions.0');
    }

    public function test_customers_keep_their_own_grants_when_roles_change(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $requesterRole = Role::query()->where('name', Role::REQUESTER)->firstOrFail();
        $customer = $this->userWithRole(Role::REQUESTER);
        $ticket = $this->ticketFor($customer);

        $this->actingAs($admin)
            ->patch(route('settings.roles.update', $requesterRole), ['permissions' => [
                Permission::CreateTickets->value,
                Permission::ViewOwnTickets->value,
                Permission::ReplyToOwnTickets->value,
            ]])
            ->assertRedirect();

        $this->actingAs($customer)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($customer)->post(route('tickets.close', $ticket))->assertRedirect();
    }
}
