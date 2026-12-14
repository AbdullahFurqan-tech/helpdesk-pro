<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketMeta;

/*
|--------------------------------------------------------------------------
| Ticket creation
|--------------------------------------------------------------------------
*/

beforeEach(function (): void {
    seedDesk();

    $this->category = deskCategory();
    $this->requester = deskUser('requester');
});

it('lets a customer create a ticket', function (): void {
    $response = $this->actingAs($this->requester)->post(route('tickets.store'), [
        'subject' => 'Laptop will not start',
        'description' => 'Nothing happens when I press power.',
        'category_id' => $this->category->id,
        'priority' => TicketPriority::High->value,
    ]);

    $ticket = Ticket::query()->firstOrFail();

    $response->assertRedirect(route('tickets.show', $ticket));

    expect($ticket->subject)->toBe('Laptop will not start')
        ->and($ticket->user_id)->toBe($this->requester->id)
        ->and($ticket->category_id)->toBe($this->category->id)
        ->and($ticket->department_id)->toBe($this->category->department_id)
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBe(TicketPriority::High)
        ->and($ticket->reference)->toBe('HD-'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT));
});

it('starts both SLA clocks and records the opening move', function (): void {
    $this->actingAs($this->requester)->post(route('tickets.store'), [
        'subject' => 'Printer jam',
        'description' => 'Every job jams.',
        'category_id' => $this->category->id,
        'priority' => TicketPriority::Medium->value,
    ]);

    $ticket = Ticket::query()->firstOrFail();
    $hours = deskFirstResponseHours(TicketPriority::Medium->value);

    expect($ticket->response_due_at)->not->toBeNull()
        ->and($ticket->due_at)->not->toBeNull()
        ->and((int) round(($ticket->response_due_at->getTimestamp() - $ticket->created_at->getTimestamp()) / 3600))->toBe($hours)
        ->and($ticket->first_response_at)->toBeNull();

    $this->assertDatabaseHas('ticket_status_histories', [
        'ticket_id' => $ticket->id,
        'from_status' => null,
        'to_status' => TicketStatus::Open->value,
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'ticket.created',
        'subject_id' => $ticket->id,
    ]);
});

it('rejects a ticket with missing or invalid fields', function (): void {
    $this->actingAs($this->requester)
        ->post(route('tickets.store'), [
            'subject' => '',
            'description' => '',
            'category_id' => 999999,
            'priority' => 'not-a-priority',
        ])
        ->assertSessionHasErrors(['subject', 'description', 'category_id', 'priority']);

    expect(Ticket::query()->count())->toBe(0);
});

it('rejects a subject that is too long', function (): void {
    $this->actingAs($this->requester)
        ->post(route('tickets.store'), [
            'subject' => str_repeat('a', 151),
            'description' => 'Long subject.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::Low->value,
        ])
        ->assertSessionHasErrors('subject');
});

it('refuses ticket creation to a user without the permission', function (): void {
    $role = Role::factory()->create(['name' => 'observer']);
    $observer = User::factory()->create([
        'role_id' => $role->id,
        'email_verified_at' => now(),
        'is_active' => true,
    ]);

    $this->actingAs($observer)
        ->post(route('tickets.store'), [
            'subject' => 'Not allowed',
            'description' => 'This user has no ticket permission.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::Low->value,
        ])
        ->assertForbidden();

    expect(Ticket::query()->count())->toBe(0);
});

it('only accepts priorities that are switched on', function (): void {
    TicketMeta::priority(TicketPriority::Low)?->forceFill(['is_active' => false])->save();

    $this->actingAs($this->requester)
        ->post(route('tickets.store'), [
            'subject' => 'Low priority attempt',
            'description' => 'This priority is disabled.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::Low->value,
        ])
        ->assertSessionHasErrors('priority');
});
