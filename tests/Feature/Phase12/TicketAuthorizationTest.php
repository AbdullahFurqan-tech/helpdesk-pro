<?php

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;

/*
|--------------------------------------------------------------------------
| Ticket authorization
|--------------------------------------------------------------------------
|
| Every rule here is checked in both directions: who may read a ticket and
| who may not.
|
*/

beforeEach(function (): void {
    seedDesk();

    $this->department = Department::factory()->create();
    $this->category = deskCategory($this->department);
    $this->admin = deskUser('admin');
    $this->agent = deskUser('agent', ['department_id' => $this->department->id]);
    $this->otherAgent = deskUser('agent', ['department_id' => $this->department->id]);
    $this->requester = deskUser('requester');
    $this->otherRequester = deskUser('requester');

    $this->own = deskTicket($this->requester, $this->category, ['subject' => 'My own printer']);
    $this->theirs = deskTicket($this->otherRequester, $this->category, ['subject' => 'Someone else printer']);
});

it('lets a customer read their own ticket', function (): void {
    $this->actingAs($this->requester)
        ->get(route('tickets.show', $this->own))
        ->assertOk()
        ->assertSee('My own printer');
});

it('stops a customer from reading another customers ticket', function (): void {
    $this->actingAs($this->requester)
        ->get(route('tickets.show', $this->theirs))
        ->assertForbidden();
});

it('lists only the tickets a customer owns', function (): void {
    $this->actingAs($this->requester)
        ->get(route('tickets.index'))
        ->assertOk()
        ->assertSee('My own printer')
        ->assertDontSee('Someone else printer');
});

it('lets an agent read the unassigned queue', function (): void {
    $this->actingAs($this->agent)
        ->get(route('tickets.show', $this->own))
        ->assertOk();
});

it('stops an agent from reading a colleagues assigned ticket', function (): void {
    $this->own->forceFill([
        'assigned_to' => $this->otherAgent->id,
        'status' => TicketStatus::InProgress,
    ])->save();

    $this->actingAs($this->agent)
        ->get(route('tickets.show', $this->own))
        ->assertForbidden();
});

it('lets an agent read the ticket assigned to them', function (): void {
    $this->own->forceFill([
        'assigned_to' => $this->agent->id,
        'status' => TicketStatus::InProgress,
    ])->save();

    $this->actingAs($this->agent)
        ->get(route('tickets.show', $this->own))
        ->assertOk();
});

it('lets an administrator read every ticket', function (): void {
    $this->actingAs($this->admin)
        ->get(route('tickets.show', $this->own))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('tickets.show', $this->theirs))
        ->assertOk();
});

it('stops a customer from changing status or priority', function (): void {
    $this->actingAs($this->requester)
        ->patch(route('tickets.status', $this->own), ['status' => TicketStatus::Resolved->value])
        ->assertForbidden();

    $this->actingAs($this->requester)
        ->patch(route('tickets.priority', $this->own), ['priority' => 'urgent'])
        ->assertForbidden();

    expect($this->own->fresh()->status)->toBe(TicketStatus::Open);
});

it('stops an agent from changing a ticket they cannot see', function (): void {
    $this->own->forceFill([
        'assigned_to' => $this->otherAgent->id,
        'status' => TicketStatus::InProgress,
    ])->save();

    $this->actingAs($this->agent)
        ->patch(route('tickets.status', $this->own), ['status' => TicketStatus::Resolved->value])
        ->assertForbidden();

    expect($this->own->fresh()->status)->toBe(TicketStatus::InProgress);
});

it('keeps the listing scoped for each role', function (): void {
    expect(Ticket::query()->visibleTo($this->requester)->pluck('id')->all())->toBe([$this->own->id])
        ->and(Ticket::query()->visibleTo($this->admin)->count())->toBe(2);

    $this->own->forceFill(['assigned_to' => $this->agent->id])->save();

    expect(Ticket::query()->visibleTo($this->agent)->pluck('id')->all())
        ->toBe([$this->own->id, $this->theirs->id]);
});
