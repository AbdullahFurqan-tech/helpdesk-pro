<?php

namespace Tests\Feature;

use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\TicketList;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Department;
use App\Models\Priority;
use App\Models\Role;
use App\Models\SlaRule;
use App\Models\Ticket;
use App\Models\TicketStatusSetting;
use App\Models\User;
use App\Support\SlaTracker;
use App\Support\TicketWorkflow;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class SlaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private User $requester;

    private Department $department;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        foreach (TicketStatus::cases() as $index => $status) {
            TicketStatusSetting::query()->create([
                'key' => $status->value,
                'sort_order' => $index,
                'is_active' => true,
            ]);
        }

        foreach (TicketPriority::cases() as $index => $priority) {
            Priority::query()->create([
                'key' => $priority->value,
                'first_response_hours' => 4,
                'resolution_hours' => 48,
                'sort_order' => $index,
                'is_active' => true,
            ]);
        }

        $this->department = Department::query()->create(['name' => 'IT', 'slug' => 'it', 'is_active' => true]);
        $this->category = Category::query()->create([
            'department_id' => $this->department->id,
            'name' => 'Hardware',
            'slug' => 'hardware',
            'is_active' => true,
        ]);

        $this->admin = $this->makeUser('Admin', 'admin@test.test', Role::ADMIN);
        $this->agent = $this->makeUser('Agent', 'agent@test.test', Role::AGENT, $this->department->id);
        $this->requester = $this->makeUser('Customer', 'customer@test.test', Role::REQUESTER, $this->department->id);
    }

    private function makeUser(string $name, string $email, string $role, ?int $departmentId = null): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role_id' => Role::query()->where('name', $role)->value('id'),
            'department_id' => $departmentId,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function makeTicket(array $attributes = []): Ticket
    {
        return Ticket::query()->create(array_merge([
            'subject' => 'Printer jam',
            'description' => 'The printer jams on every job.',
            'user_id' => $this->requester->id,
            'department_id' => $this->department->id,
            'category_id' => $this->category->id,
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Medium,
            'response_due_at' => now()->addHours(2),
            'due_at' => now()->addHours(24),
        ], $attributes));
    }

    public function test_a_new_ticket_gets_both_deadlines_from_its_sla_rule(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        SlaRule::query()->create([
            'name' => 'Urgent incidents',
            'priority' => TicketPriority::Urgent->value,
            'first_response_hours' => 1,
            'resolution_hours' => 4,
            'is_active' => true,
        ]);

        $ticket = TicketWorkflow::create($this->requester, [
            'subject' => 'Production is down',
            'description' => 'Nothing loads for anyone.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::Urgent->value,
        ]);

        $this->assertSame(now()->addHour()->timestamp, $ticket->response_due_at->timestamp);
        $this->assertSame(now()->addHours(4)->timestamp, $ticket->due_at->timestamp);
        $this->assertSame(SlaStatus::Normal, $ticket->slaState());
    }

    public function test_the_sla_state_moves_from_normal_to_at_risk_to_breached(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $ticket = $this->makeTicket([
            'response_due_at' => now()->addMinutes(60),
            'due_at' => now()->addHours(10),
        ]);

        $this->assertSame(SlaStatus::Normal, $ticket->slaState());

        // Inside the last quarter of the one-hour response window.
        $this->travelTo($ticket->created_at->copy()->addMinutes(50));

        $this->assertSame(SlaStatus::AtRisk, $ticket->fresh()->slaState());

        $this->travelTo($ticket->created_at->copy()->addMinutes(61));

        $this->assertSame(SlaStatus::Breached, $ticket->fresh()->slaState());
    }

    public function test_the_response_clock_stops_after_the_first_reply(): void
    {
        $ticket = $this->makeTicket([
            'response_due_at' => now()->subHours(3),
            'first_response_at' => now()->subHours(2),
            'due_at' => now()->addHours(5),
        ]);

        $this->assertSame(SlaStatus::Normal, $ticket->responseSlaState());
        $this->assertSame(SlaStatus::Normal, $ticket->slaState());
    }

    public function test_the_scheduled_check_escalates_a_breach_only_once(): void
    {
        $ticket = $this->makeTicket([
            'response_due_at' => now()->subHour(),
            'due_at' => now()->subHour(),
        ]);

        $this->artisan('helpdesk:check-sla')->assertSuccessful();

        $ticket->refresh();

        $this->assertSame(SlaStatus::Breached, $ticket->sla_status);
        $this->assertNotNull($ticket->escalated_at);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame(1, AuditLog::query()->where('event', 'ticket.escalated')->count());

        $notification = $this->admin->notifications()->firstOrFail();
        $this->assertStringContainsString('SLA breached', $notification->data['message']);

        // A second sweep must not escalate again.
        $this->artisan('helpdesk:check-sla')->assertSuccessful();

        $this->assertSame(TicketPriority::High, $ticket->fresh()->priority);
        $this->assertSame(1, AuditLog::query()->where('event', 'ticket.escalated')->count());
    }

    public function test_settled_tickets_are_never_escalated(): void
    {
        $ticket = $this->makeTicket([
            'status' => TicketStatus::Resolved,
            'resolved_at' => now(),
            'response_due_at' => now()->subDay(),
            'due_at' => now()->subDay(),
        ]);

        $this->artisan('helpdesk:check-sla')->assertSuccessful();

        $ticket->refresh();

        $this->assertNull($ticket->escalated_at);
        $this->assertSame(SlaStatus::Normal, $ticket->sla_status);
        $this->assertSame(TicketPriority::Medium, $ticket->priority);
    }

    public function test_the_sweep_marks_an_approaching_ticket_as_at_risk_without_escalating(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $ticket = $this->makeTicket([
            'response_due_at' => now()->addMinutes(20),
            'due_at' => now()->addHours(6),
        ]);

        $this->travel(10)->minutes();

        $this->artisan('helpdesk:check-sla')->assertSuccessful();

        $ticket->refresh();

        $this->assertSame(SlaStatus::AtRisk, $ticket->sla_status);
        $this->assertNull($ticket->escalated_at);
        $this->assertSame(TicketPriority::Medium, $ticket->priority);
    }

    public function test_changing_the_priority_restarts_both_clocks(): void
    {
        SlaRule::query()->create([
            'name' => 'Urgent incidents',
            'priority' => TicketPriority::Urgent->value,
            'first_response_hours' => 1,
            'resolution_hours' => 8,
            'is_active' => true,
        ]);

        $ticket = $this->makeTicket(['due_at' => now()->subHour(), 'response_due_at' => now()->subHour()]);

        TicketWorkflow::changePriority($ticket->fresh(), TicketPriority::Urgent, $this->admin);

        $ticket->refresh();

        $this->assertSame(now()->addHour()->timestamp, $ticket->response_due_at->timestamp);
        $this->assertSame(now()->addHours(8)->timestamp, $ticket->due_at->timestamp);
        $this->assertSame(SlaStatus::Normal, $ticket->sla_status);
    }

    public function test_the_queue_can_be_filtered_by_sla_state(): void
    {
        $this->makeTicket(['subject' => 'Breached printer']);
        $this->makeTicket(['subject' => 'Healthy printer', 'sla_status' => SlaStatus::Normal]);

        Ticket::query()->where('subject', 'Breached printer')->update(['sla_status' => SlaStatus::Breached->value]);

        Livewire::actingAs($this->admin)
            ->test(TicketList::class)
            ->dispatch(
                'ticket-filters-updated',
                status: '',
                priority: '',
                department: '',
                assignee: '',
                sla: SlaStatus::Breached->value,
                sort: 'newest',
            )
            ->assertSee('Breached printer')
            ->assertDontSee('Healthy printer');
    }

    public function test_the_sla_check_is_scheduled_every_five_minutes(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('helpdesk:check-sla')
            ->assertSuccessful();
    }

    public function test_the_tracker_exposes_the_worst_of_the_two_clocks(): void
    {
        $ticket = $this->makeTicket([
            'response_due_at' => now()->addHours(3),
            'due_at' => now()->addMinutes(10),
        ]);

        $this->assertSame(SlaStatus::AtRisk, SlaTracker::ticketState($ticket));
    }
}
