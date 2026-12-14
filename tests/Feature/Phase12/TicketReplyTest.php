<?php

use App\Enums\TicketStatus;
use App\Livewire\Tickets\TicketConversation;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Ticket replies
|--------------------------------------------------------------------------
*/

beforeEach(function (): void {
    seedDesk();

    Mail::fake();

    $this->department = Department::factory()->create();
    $this->category = deskCategory($this->department);
    $this->admin = deskUser('admin');
    $this->agent = deskUser('agent', ['department_id' => $this->department->id]);
    $this->requester = deskUser('requester');
    $this->otherRequester = deskUser('requester');
    $this->ticket = deskTicket($this->requester, $this->category);
});

it('lets an agent reply to an assigned ticket', function (): void {
    $this->ticket->forceFill(['assigned_to' => $this->agent->id])->save();

    $this->actingAs($this->agent);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->set('body', 'We are looking into it.')
        ->call('save')
        ->assertHasNoErrors();

    $reply = TicketReply::query()->firstOrFail();

    expect($reply->body)->toBe('We are looking into it.')
        ->and($reply->user_id)->toBe($this->agent->id)
        ->and($reply->is_internal)->toBeFalse()
        ->and($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress)
        ->and($this->ticket->fresh()->first_response_at)->not->toBeNull();
});

it('lets the customer continue the conversation on their own ticket', function (): void {
    $this->actingAs($this->requester);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->set('body', 'Any update on this?')
        ->call('save')
        ->assertHasNoErrors();

    expect(TicketReply::query()->count())->toBe(1)
        ->and(TicketReply::query()->firstOrFail()->user_id)->toBe($this->requester->id);
});

it('restarts a waiting ticket when the customer answers', function (): void {
    $this->ticket->forceFill(['status' => TicketStatus::Pending])->save();

    $this->actingAs($this->requester);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket->fresh()])
        ->set('body', 'Here is the extra information.')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress);
});

it('does not count an internal note as the first response', function (): void {
    $this->actingAs($this->agent);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->set('body', 'Customer is on the legacy VPN.')
        ->set('is_internal', true)
        ->call('save')
        ->assertHasNoErrors();

    $reply = TicketReply::query()->firstOrFail();

    expect($reply->is_internal)->toBeTrue()
        ->and($this->ticket->fresh()->first_response_at)->toBeNull();
});

it('refuses a reply to a customer who does not own the ticket', function (): void {
    $this->actingAs($this->otherRequester);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->set('body', 'I should not be able to write here.')
        ->call('save')
        ->assertForbidden();

    expect(TicketReply::query()->count())->toBe(0);
});

it('refuses an internal note from a customer', function (): void {
    $this->actingAs($this->requester);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->set('body', 'Hidden note attempt.')
        ->set('is_internal', true)
        ->call('save')
        ->assertForbidden();

    expect(TicketReply::query()->count())->toBe(0);
});

it('hides internal notes from the customer', function (): void {
    $this->actingAs($this->agent);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->set('body', 'Internal diagnostics only.')
        ->set('is_internal', true)
        ->call('save')
        ->assertHasNoErrors();

    $this->actingAs($this->requester);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->assertDontSee('Internal diagnostics only.');

    $this->actingAs($this->agent);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->assertSee('Internal diagnostics only.');
});

it('refuses a reply to a closed ticket', function (): void {
    $this->ticket->forceFill([
        'status' => TicketStatus::Closed,
        'closed_at' => now(),
    ])->save();

    $this->actingAs($this->requester);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket->fresh()])
        ->set('body', 'One more thing.')
        ->call('save')
        ->assertHasErrors('body');

    expect(TicketReply::query()->count())->toBe(0);
});

it('refuses an empty reply', function (): void {
    $this->actingAs($this->requester);

    Livewire::test(TicketConversation::class, ['ticket' => $this->ticket])
        ->set('body', '')
        ->call('save')
        ->assertHasErrors(['body' => 'required']);

    expect(TicketReply::query()->count())->toBe(0);
});
