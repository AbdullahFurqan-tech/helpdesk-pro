<?php

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use Illuminate\Support\Facades\Mail;

/*
|--------------------------------------------------------------------------
| Ticket assignment
|--------------------------------------------------------------------------
*/

beforeEach(function (): void {
    seedDesk();

    Mail::fake();

    $this->department = Department::factory()->create();
    $this->category = deskCategory($this->department);
    $this->admin = deskUser('admin');
    $this->agent = deskUser('agent', ['department_id' => $this->department->id]);
    $this->otherAgent = deskUser('agent', ['department_id' => $this->department->id]);
    $this->requester = deskUser('requester');
    $this->ticket = deskTicket($this->requester, $this->category);
});

it('lets an administrator assign a ticket to an agent', function (): void {
    $this->actingAs($this->admin)
        ->patch(route('tickets.assign', $this->ticket), [
            'assigned_to' => $this->agent->id,
            'note' => 'Network team.',
        ])
        ->assertRedirect();

    expect($this->ticket->fresh()->assigned_to)->toBe($this->agent->id);

    $this->assertDatabaseHas('ticket_assignments', [
        'ticket_id' => $this->ticket->id,
        'user_id' => $this->agent->id,
        'assigned_by' => $this->admin->id,
        'note' => 'Network team.',
    ]);

    $this->assertDatabaseHas('audit_logs', ['event' => 'ticket.assigned']);
});

it('tells the agent that a ticket landed on their desk', function (): void {
    $this->actingAs($this->admin)
        ->patch(route('tickets.assign', $this->ticket), ['assigned_to' => $this->agent->id]);

    expect($this->agent->notifications()->count())->toBe(1)
        ->and($this->otherAgent->notifications()->count())->toBe(0);
});

it('keeps assignment away from agents', function (): void {
    $this->actingAs($this->agent)
        ->patch(route('tickets.assign', $this->ticket), ['assigned_to' => $this->agent->id])
        ->assertForbidden();

    expect($this->ticket->fresh()->assigned_to)->toBeNull();
});

it('keeps assignment away from the customer', function (): void {
    $this->actingAs($this->requester)
        ->patch(route('tickets.assign', $this->ticket), ['assigned_to' => $this->agent->id])
        ->assertForbidden();

    expect($this->ticket->fresh()->assigned_to)->toBeNull();
});

it('moves a ticket from one agent to another and keeps the history', function (): void {
    $this->actingAs($this->admin)
        ->patch(route('tickets.assign', $this->ticket), ['assigned_to' => $this->agent->id])
        ->assertRedirect();

    $this->actingAs($this->admin)
        ->patch(route('tickets.assign', $this->ticket), ['assigned_to' => $this->otherAgent->id])
        ->assertRedirect();

    expect($this->ticket->fresh()->assigned_to)->toBe($this->otherAgent->id);

    $this->assertDatabaseCount('ticket_assignments', 2);
});

it('lets an administrator take a ticket back to the unassigned queue', function (): void {
    $this->ticket->forceFill(['assigned_to' => $this->agent->id])->save();

    $this->actingAs($this->admin)
        ->patch(route('tickets.assign', $this->ticket), ['assigned_to' => null])
        ->assertRedirect();

    expect($this->ticket->fresh()->assigned_to)->toBeNull();

    $this->assertDatabaseHas('ticket_assignments', [
        'ticket_id' => $this->ticket->id,
        'user_id' => null,
        'assigned_by' => $this->admin->id,
    ]);
});

it('shows an assigned ticket to its agent and hides it from other agents', function (): void {
    $this->ticket->forceFill([
        'assigned_to' => $this->agent->id,
        'status' => TicketStatus::InProgress,
    ])->save();

    $this->actingAs($this->agent)
        ->get(route('tickets.show', $this->ticket))
        ->assertOk()
        ->assertSee($this->ticket->subject);

    $this->actingAs($this->otherAgent)
        ->get(route('tickets.show', $this->ticket))
        ->assertForbidden();
});
