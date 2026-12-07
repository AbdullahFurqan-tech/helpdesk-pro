<?php

namespace Tests\Feature\Authorization;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\TicketReply;

class TicketAuthorizationTest extends AuthorizationTestCase
{
    public function test_customers_read_only_their_own_tickets(): void
    {
        $customer = $this->userWithRole(Role::REQUESTER);
        $other = $this->userWithRole(Role::REQUESTER);

        $own = $this->ticketFor($customer, ['subject' => 'My broken laptop']);
        $foreign = $this->ticketFor($other, ['subject' => 'Somebody else ticket']);

        $this->actingAs($customer)->get(route('tickets.show', $own))->assertOk();
        $this->actingAs($customer)->get(route('tickets.show', $foreign))->assertForbidden();

        $this->actingAs($customer)->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('My broken laptop')
            ->assertDontSee('Somebody else ticket');
    }

    public function test_agents_see_the_unassigned_queue_and_their_own_tickets(): void
    {
        $agent = $this->userWithRole(Role::AGENT);
        $colleague = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);

        $unassigned = $this->ticketFor($customer, ['subject' => 'Waiting in the queue']);
        $mine = $this->ticketFor($customer, ['subject' => 'Assigned to me', 'assigned_to' => $agent->getKey()]);
        $theirs = $this->ticketFor($customer, ['subject' => 'Owned by a colleague', 'assigned_to' => $colleague->getKey()]);

        $this->actingAs($agent)->get(route('tickets.show', $unassigned))->assertOk();
        $this->actingAs($agent)->get(route('tickets.show', $mine))->assertOk();
        $this->actingAs($agent)->get(route('tickets.show', $theirs))->assertForbidden();

        $this->actingAs($agent)->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Waiting in the queue')
            ->assertSee('Assigned to me')
            ->assertDontSee('Owned by a colleague');
    }

    public function test_administrators_read_every_ticket(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $agent = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);

        $ticket = $this->ticketFor($customer, ['assigned_to' => $agent->getKey()]);

        $this->actingAs($admin)->get(route('tickets.show', $ticket))->assertOk();
    }

    public function test_customers_cannot_triage_or_assign(): void
    {
        $customer = $this->userWithRole(Role::REQUESTER);
        $ticket = $this->ticketFor($customer);

        $this->actingAs($customer)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::Resolved->value])
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('tickets.priority', $ticket), ['priority' => TicketPriority::Urgent->value])
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $customer->getKey()])
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('tickets.tags', $ticket), ['tags' => 'urgent'])
            ->assertForbidden();

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->assigned_to);
    }

    public function test_agents_triage_the_queue_but_cannot_assign(): void
    {
        $agent = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);
        $ticket = $this->ticketFor($customer);

        $this->actingAs($agent)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::InProgress->value])
            ->assertRedirect();

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);

        $this->actingAs($agent)
            ->patch(route('tickets.priority', $ticket), ['priority' => TicketPriority::High->value])
            ->assertRedirect();

        $this->assertSame(TicketPriority::High, $ticket->fresh()->priority);

        $this->actingAs($agent)
            ->patch(route('tickets.tags', $ticket), ['tags' => 'network'])
            ->assertRedirect();

        $this->actingAs($agent)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $agent->getKey()])
            ->assertForbidden();

        $this->assertNull($ticket->fresh()->assigned_to);
    }

    public function test_only_administrators_assign_tickets(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $agent = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);
        $ticket = $this->ticketFor($customer);

        $this->actingAs($admin)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $agent->getKey(), 'note' => 'Routing'])
            ->assertRedirect();

        $this->assertSame($agent->getKey(), $ticket->fresh()->assigned_to);
    }

    public function test_customers_settle_their_own_tickets_only(): void
    {
        $customer = $this->userWithRole(Role::REQUESTER);
        $other = $this->userWithRole(Role::REQUESTER);

        $own = $this->ticketFor($customer);
        $foreign = $this->ticketFor($other);

        $this->actingAs($customer)->post(route('tickets.close', $own))->assertRedirect();
        $this->assertSame(TicketStatus::Closed, $own->fresh()->status);

        $this->actingAs($customer)->post(route('tickets.reopen', $own))->assertRedirect();
        $this->assertSame(TicketStatus::Open, $own->fresh()->status);

        $this->actingAs($customer)->post(route('tickets.close', $foreign))->assertForbidden();
        $this->assertNotSame(TicketStatus::Closed, $foreign->fresh()->status);
    }

    public function test_internal_notes_are_staff_only(): void
    {
        $agent = $this->userWithRole(Role::AGENT);
        $customer = $this->userWithRole(Role::REQUESTER);
        $ticket = $this->ticketFor($customer);

        $this->actingAs($customer)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'Sneaky note', 'is_internal' => 1])
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'Public update'])
            ->assertRedirect();

        $this->assertFalse((bool) TicketReply::query()->latest('id')->firstOrFail()->is_internal);

        $this->actingAs($agent)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'Internal diagnostics', 'is_internal' => 1])
            ->assertRedirect();

        $this->assertTrue((bool) TicketReply::query()->latest('id')->firstOrFail()->is_internal);

        $this->actingAs($customer)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('Internal diagnostics')
            ->assertSee('Public update');
    }
}
