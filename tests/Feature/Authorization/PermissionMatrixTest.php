<?php

namespace Tests\Feature\Authorization;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PermissionMatrixTest extends AuthorizationTestCase
{
    public function test_administrators_hold_every_permission(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        foreach (Permission::cases() as $permission) {
            $this->assertTrue($admin->hasPermission($permission), $permission->value);
        }

        $this->assertSame(Permission::values(), $admin->permissionNames());
    }

    public function test_agents_work_tickets_but_cannot_administer_the_desk(): void
    {
        $agent = $this->userWithRole(Role::AGENT);

        $this->assertTrue($agent->hasPermission(Permission::ViewAssignedTickets));
        $this->assertTrue($agent->hasPermission(Permission::ReplyToTickets));
        $this->assertTrue($agent->hasPermission(Permission::ChangeTicketStatus));

        $this->assertFalse($agent->hasPermission(Permission::ViewAllTickets));
        $this->assertFalse($agent->hasPermission(Permission::AssignTickets));
        $this->assertFalse($agent->hasPermission(Permission::ManageUsers));
        $this->assertFalse($agent->hasPermission(Permission::ManageRoles));
        $this->assertFalse($agent->hasPermission(Permission::ManageSettings));
        $this->assertFalse($agent->hasPermission(Permission::ViewReports));
    }

    public function test_customers_only_act_on_their_own_tickets(): void
    {
        $customer = $this->userWithRole(Role::REQUESTER);

        $this->assertTrue($customer->hasPermission(Permission::CreateTickets));
        $this->assertTrue($customer->hasPermission(Permission::ViewOwnTickets));
        $this->assertTrue($customer->hasPermission(Permission::ReplyToOwnTickets));

        $this->assertFalse($customer->hasPermission(Permission::ViewAssignedTickets));
        $this->assertFalse($customer->hasPermission(Permission::ViewAllTickets));
        $this->assertFalse($customer->hasPermission(Permission::ChangeTicketStatus));
        $this->assertFalse($customer->hasPermission(Permission::AssignTickets));
        $this->assertFalse($customer->hasPermission(Permission::AddInternalNotes));
        $this->assertFalse($customer->hasPermission(Permission::ManageUsers));
    }

    public function test_permissions_are_exposed_as_gates(): void
    {
        $agent = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);

        $this->assertTrue(Gate::forUser($agent)->allows('tickets.change-status'));
        $this->assertTrue(Gate::forUser($agent)->allows('tickets.reply'));
        $this->assertFalse(Gate::forUser($agent)->allows('users.manage'));
        $this->assertFalse(Gate::forUser($agent)->allows('tickets.assign'));

        $this->assertTrue(Gate::forUser($customer)->allows('tickets.reply-own'));
        $this->assertFalse(Gate::forUser($customer)->allows('tickets.change-status'));
        $this->assertFalse(Gate::forUser($customer)->allows('roles.manage'));
    }

    public function test_a_role_without_grants_is_denied_rather_than_allowed(): void
    {
        $role = Role::factory()->create(['name' => 'auditor']);
        $user = User::factory()->create(['role_id' => $role->getKey()]);

        $this->assertFalse($user->hasPermission(Permission::ViewAllTickets));
        $this->assertFalse($user->hasPermission(Permission::ViewOwnTickets));
        $this->assertSame([], $user->permissionNames());
    }

    public function test_agent_defaults_do_not_follow_the_admin_role(): void
    {
        $agentRole = Role::query()->where('name', Role::AGENT)->firstOrFail();
        $adminRole = Role::query()->where('name', Role::ADMIN)->firstOrFail();

        $this->assertNotSame($adminRole->permissionNames(), $agentRole->permissionNames());
        $this->assertNotContains(Permission::ManageUsers->value, $agentRole->permissionNames());
    }
}
