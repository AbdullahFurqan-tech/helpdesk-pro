<?php

use App\Enums\TicketPriority;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketReply;

/*
|--------------------------------------------------------------------------
| API authorization
|--------------------------------------------------------------------------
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

    $this->mine = deskTicket($this->requester, $this->category, ['subject' => 'My ticket']);
    $this->theirs = deskTicket($this->otherRequester, $this->category, ['subject' => 'Their ticket']);
});

it('returns only the customers own tickets', function (): void {
    $response = $this->withToken($this->requester->createToken('t')->plainTextToken)
        ->getJson('/api/v1/tickets')
        ->assertOk();

    expect($response->json('meta.total'))->toBe(1)
        ->and($response->json('data.0.id'))->toBe($this->mine->id);
});

it('stops the customer from reading another customers ticket', function (): void {
    $this->withToken($this->requester->createToken('t')->plainTextToken)
        ->getJson("/api/v1/tickets/{$this->theirs->id}")
        ->assertStatus(403);
});

it('stops the customer from replying to another customers ticket', function (): void {
    $this->withToken($this->requester->createToken('t')->plainTextToken)
        ->postJson("/api/v1/tickets/{$this->theirs->id}/replies", ['body' => 'Should not land'])
        ->assertStatus(403);

    expect(TicketReply::query()->count())->toBe(0);
});

it('keeps the customers own reply public', function (): void {
    $this->withToken($this->requester->createToken('t')->plainTextToken)
        ->postJson("/api/v1/tickets/{$this->mine->id}/replies", ['body' => 'Any update?'])
        ->assertStatus(201)
        ->assertJsonPath('data.is_internal', false);
});

it('stops the customer from writing an internal note', function (): void {
    $this->withToken($this->requester->createToken('t')->plainTextToken)
        ->postJson("/api/v1/tickets/{$this->mine->id}/replies", [
            'body' => 'Hidden note attempt',
            'is_internal' => true,
        ])
        ->assertStatus(403);

    $this->assertDatabaseMissing('ticket_replies', ['body' => 'Hidden note attempt']);
});

it('stops an agent from reading a colleagues assigned ticket', function (): void {
    $this->mine->forceFill(['assigned_to' => $this->otherAgent->id])->save();

    $this->withToken($this->agent->createToken('t')->plainTextToken)
        ->getJson("/api/v1/tickets/{$this->mine->id}")
        ->assertStatus(403);
});

it('lets an agent read the ticket assigned to them', function (): void {
    $this->mine->forceFill(['assigned_to' => $this->agent->id])->save();

    $this->withToken($this->agent->createToken('t')->plainTextToken)
        ->getJson("/api/v1/tickets/{$this->mine->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $this->mine->id);
});

it('lets an administrator read every ticket', function (): void {
    $token = $this->admin->createToken('t')->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/v1/tickets/{$this->mine->id}")
        ->assertOk();

    $this->withToken($token)
        ->getJson("/api/v1/tickets/{$this->theirs->id}")
        ->assertOk();
});

it('hides internal notes from a customer over the API', function (): void {
    TicketReply::query()->create([
        'ticket_id' => $this->mine->id,
        'user_id' => $this->admin->id,
        'body' => 'Internal only',
        'is_internal' => true,
    ]);

    TicketReply::query()->create([
        'ticket_id' => $this->mine->id,
        'user_id' => $this->requester->id,
        'body' => 'Public reply',
        'is_internal' => false,
    ]);

    $response = $this->withToken($this->requester->createToken('t')->plainTextToken)
        ->getJson("/api/v1/tickets/{$this->mine->id}/replies")
        ->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.body'))->toBe('Public reply');
});

it('creates the ticket for the token user, not the posted user', function (): void {
    $this->withToken($this->requester->createToken('t')->plainTextToken)
        ->postJson('/api/v1/tickets', [
            'subject' => 'Mass assignment attempt',
            'description' => 'The requester must come from the token.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::Medium->value,
            'user_id' => $this->admin->id,
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.user_id', $this->requester->id);

    $this->assertDatabaseHas('tickets', [
        'subject' => 'Mass assignment attempt',
        'user_id' => $this->requester->id,
    ]);
});

it('clamps the page size', function (): void {
    $response = $this->withToken($this->admin->createToken('t')->plainTextToken)
        ->getJson('/api/v1/tickets?per_page=100000')
        ->assertOk();

    expect($response->json('meta.per_page'))->toBeLessThanOrEqual(100)
        ->and($response->json('data'))->toHaveCount(Ticket::query()->count());
});

it('refuses an unknown API path rather than the web page', function (): void {
    $this->withToken($this->admin->createToken('t')->plainTextToken)
        ->getJson('/api/v1/unknown')
        ->assertNotFound();
});
