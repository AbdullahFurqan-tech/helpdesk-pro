<?php

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
|--------------------------------------------------------------------------
| Role permissions
|--------------------------------------------------------------------------
*/

beforeEach(function (): void {
    seedDesk();
});

it('gives the administrator every permission', function (): void {
    $admin = deskUser('admin');

    foreach (Permission::cases() as $permission) {
        expect($admin->hasPermission($permission))->toBeTrue();
    }
});

it('lets an agent work tickets but not administer the desk', function (string $permission, bool $allowed): void {
    expect(deskUser('agent')->hasPermission(Permission::from($permission)))->toBe($allowed);
})->with([
    'view assigned tickets' => [Permission::ViewAssignedTickets->value, true],
    'reply to tickets' => [Permission::ReplyToTickets->value, true],
    'change status' => [Permission::ChangeTicketStatus->value, true],
    'add internal notes' => [Permission::AddInternalNotes->value, true],
    'view all tickets' => [Permission::ViewAllTickets->value, false],
    'assign tickets' => [Permission::AssignTickets->value, false],
    'manage users' => [Permission::ManageUsers->value, false],
    'manage roles' => [Permission::ManageRoles->value, false],
    'manage settings' => [Permission::ManageSettings->value, false],
    'view reports' => [Permission::ViewReports->value, false],
]);

it('lets a customer act only on their own tickets', function (string $permission, bool $allowed): void {
    expect(deskUser('requester')->hasPermission(Permission::from($permission)))->toBe($allowed);
})->with([
    'create tickets' => [Permission::CreateTickets->value, true],
    'view own tickets' => [Permission::ViewOwnTickets->value, true],
    'reply to own tickets' => [Permission::ReplyToOwnTickets->value, true],
    'view all tickets' => [Permission::ViewAllTickets->value, false],
    'view assigned tickets' => [Permission::ViewAssignedTickets->value, false],
    'change status' => [Permission::ChangeTicketStatus->value, false],
    'add internal notes' => [Permission::AddInternalNotes->value, false],
    'manage users' => [Permission::ManageUsers->value, false],
]);

it('exposes each permission as a gate ability', function (): void {
    $agent = deskUser('agent');
    $customer = deskUser('requester');

    expect(Gate::forUser($agent)->allows('tickets.change-status'))->toBeTrue()
        ->and(Gate::forUser($agent)->allows('users.manage'))->toBeFalse()
        ->and(Gate::forUser($customer)->allows('tickets.reply-own'))->toBeTrue()
        ->and(Gate::forUser($customer)->allows('roles.manage'))->toBeFalse();
});

it('denies a role that was granted nothing', function (): void {
    $role = Role::factory()->create(['name' => 'auditor']);
    $user = User::factory()->create(['role_id' => $role->id]);

    expect($user->permissionNames())->toBe([])
        ->and($user->hasPermission(Permission::ViewAllTickets))->toBeFalse();
});

it('keeps the agent defaults apart from the administrator defaults', function (): void {
    $agent = Role::query()->where('name', Role::AGENT)->firstOrFail();
    $admin = Role::query()->where('name', Role::ADMIN)->firstOrFail();

    expect($agent->permissionNames())->not->toBe($admin->permissionNames())
        ->and($agent->permissionNames())->not->toContain(Permission::ManageUsers->value);
});
