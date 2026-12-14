<?php

use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Priority;
use App\Models\SlaRule;
use App\Support\SlaTracker;
use App\Support\TicketWorkflow;
use Illuminate\Support\Carbon;

/*
|--------------------------------------------------------------------------
| SLA calculation
|--------------------------------------------------------------------------
*/

beforeEach(function (): void {
    seedDesk();

    $this->travelTo(Carbon::parse('2026-12-14 09:00:00'));

    $this->department = Department::factory()->create();
    $this->category = deskCategory($this->department);
    $this->requester = deskUser('requester');
    $this->admin = deskUser('admin');
});

it('takes both deadlines from the priority settings', function (): void {
    $ticket = TicketWorkflow::create($this->requester, [
        'subject' => 'Monitor flickers',
        'description' => 'The screen flickers all day.',
        'category_id' => $this->category->id,
        'priority' => TicketPriority::High->value,
    ]);

    $priority = Priority::query()->where('key', TicketPriority::High->value)->firstOrFail();

    expect($ticket->response_due_at->timestamp)
        ->toBe(now()->addHours($priority->first_response_hours)->timestamp)
        ->and($ticket->due_at->timestamp)
        ->toBe(now()->addHours($priority->resolution_hours)->timestamp);
});

it('lets a department rule override the desk priority', function (): void {
    SlaRule::query()->create([
        'name' => 'Urgent in this department',
        'priority' => TicketPriority::Urgent->value,
        'department_id' => $this->department->id,
        'first_response_hours' => 1,
        'resolution_hours' => 4,
        'is_active' => true,
    ]);

    $ticket = TicketWorkflow::create($this->requester, [
        'subject' => 'Production is down',
        'description' => 'Nothing loads.',
        'category_id' => $this->category->id,
        'priority' => TicketPriority::Urgent->value,
    ]);

    expect($ticket->response_due_at->timestamp)->toBe(now()->addHour()->timestamp)
        ->and($ticket->due_at->timestamp)->toBe(now()->addHours(4)->timestamp);
});

it('moves a ticket from normal to at risk to breached', function (): void {
    $ticket = deskTicket($this->requester, $this->category, [
        'response_due_at' => now()->addHour(),
        'due_at' => now()->addHours(10),
    ]);

    expect($ticket->slaState())->toBe(SlaStatus::Normal);

    $this->travelTo($ticket->created_at->copy()->addMinutes(50));

    expect($ticket->fresh()->slaState())->toBe(SlaStatus::AtRisk);

    $this->travelTo($ticket->created_at->copy()->addMinutes(61));

    expect($ticket->fresh()->slaState())->toBe(SlaStatus::Breached);
});

it('stops the response clock after the first public reply', function (): void {
    $ticket = deskTicket($this->requester, $this->category, [
        'response_due_at' => now()->subHours(3),
        'first_response_at' => now()->subHours(2),
        'due_at' => now()->addHours(5),
    ]);

    expect($ticket->responseSlaState())->toBe(SlaStatus::Normal)
        ->and($ticket->slaState())->toBe(SlaStatus::Normal);
});

it('runs no clocks on a settled ticket', function (): void {
    $ticket = deskTicket($this->requester, $this->category, [
        'status' => TicketStatus::Resolved,
        'resolved_at' => now(),
        'response_due_at' => now()->subDay(),
        'due_at' => now()->subDay(),
    ]);

    expect($ticket->slaState())->toBe(SlaStatus::Normal);
});

it('escalates a breach once and not again', function (): void {
    $ticket = deskTicket($this->requester, $this->category, [
        'response_due_at' => now()->subHour(),
        'due_at' => now()->subHour(),
    ]);

    $this->artisan('helpdesk:check-sla')->assertSuccessful();

    $ticket->refresh();

    expect($ticket->sla_status)->toBe(SlaStatus::Breached)
        ->and($ticket->escalated_at)->not->toBeNull()
        ->and($ticket->priority)->toBe(TicketPriority::High);

    $this->artisan('helpdesk:check-sla')->assertSuccessful();

    expect($ticket->fresh()->priority)->toBe(TicketPriority::High)
        ->and(AuditLog::query()->where('event', 'ticket.escalated')->count())->toBe(1);
});

it('never escalates a settled ticket', function (): void {
    $ticket = deskTicket($this->requester, $this->category, [
        'status' => TicketStatus::Closed,
        'closed_at' => now(),
        'due_at' => now()->subDay(),
    ]);

    $this->artisan('helpdesk:check-sla')->assertSuccessful();

    expect($ticket->fresh()->escalated_at)->toBeNull()
        ->and($ticket->fresh()->priority)->toBe(TicketPriority::Medium);
});

it('marks an approaching ticket at risk without escalating it', function (): void {
    $ticket = deskTicket($this->requester, $this->category, [
        'response_due_at' => now()->addMinutes(20),
        'due_at' => now()->addHours(6),
    ]);

    $this->travel(10)->minutes();

    $this->artisan('helpdesk:check-sla')->assertSuccessful();

    $ticket->refresh();

    expect($ticket->sla_status)->toBe(SlaStatus::AtRisk)
        ->and($ticket->escalated_at)->toBeNull()
        ->and($ticket->priority)->toBe(TicketPriority::Medium);
});

it('restarts both clocks when the priority changes', function (): void {
    SlaRule::query()->create([
        'name' => 'Urgent incidents',
        'priority' => TicketPriority::Urgent->value,
        'first_response_hours' => 1,
        'resolution_hours' => 8,
        'is_active' => true,
    ]);

    $ticket = deskTicket($this->requester, $this->category, [
        'response_due_at' => now()->subHour(),
        'due_at' => now()->subHour(),
    ]);

    TicketWorkflow::changePriority($ticket, TicketPriority::Urgent, $this->admin);

    $ticket->refresh();

    expect($ticket->response_due_at->timestamp)->toBe(now()->addHour()->timestamp)
        ->and($ticket->due_at->timestamp)->toBe(now()->addHours(8)->timestamp)
        ->and($ticket->sla_status)->toBe(SlaStatus::Normal);
});

it('reports the worse of the two clocks', function (): void {
    $ticket = deskTicket($this->requester, $this->category, [
        'response_due_at' => now()->addHours(3),
        'due_at' => now()->addMinutes(10),
    ]);

    expect(SlaTracker::ticketState($ticket))->toBe(SlaStatus::AtRisk);
});
