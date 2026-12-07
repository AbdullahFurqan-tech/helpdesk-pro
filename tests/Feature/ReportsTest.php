<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\TicketStatusSetting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private User $requester;

    private User $otherRequester;

    private Department $department;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        foreach (TicketStatus::cases() as $index => $status) {
            TicketStatusSetting::query()->create([
                'key' => $status->value,
                'sort_order' => $index,
                'is_active' => true,
            ]);
        }

        $this->department = Department::query()->create([
            'name' => 'IT',
            'slug' => 'it',
            'is_active' => true,
        ]);

        $this->category = Category::query()->create([
            'department_id' => $this->department->id,
            'name' => 'Hardware',
            'slug' => 'hardware',
            'is_active' => true,
        ]);

        $this->admin = $this->makeUser('Admin', 'admin@test.test', Role::ADMIN);
        $this->agent = $this->makeUser('Agent', 'agent@test.test', Role::AGENT);
        $this->requester = $this->makeUser('Customer', 'customer@test.test', Role::REQUESTER);
        $this->otherRequester = $this->makeUser('Other', 'other@test.test', Role::REQUESTER);
    }

    private function makeUser(string $name, string $email, string $role): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role_id' => Role::query()->where('name', $role)->value('id'),
            'department_id' => $this->department->id,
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
        ], $attributes));
    }

    private function stamp(Ticket $ticket, Carbon $createdAt): Ticket
    {
        $ticket->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $ticket->fresh();
    }

    public function test_the_dashboard_shows_real_ticket_totals(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $this->makeTicket(['status' => TicketStatus::Open]);
        $this->makeTicket(['status' => TicketStatus::Pending]);
        $this->makeTicket(['status' => TicketStatus::InProgress]);
        $this->makeTicket(['status' => TicketStatus::Resolved, 'resolved_at' => now()]);
        $this->makeTicket(['status' => TicketStatus::Closed, 'resolved_at' => now(), 'closed_at' => now()]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total tickets')
            ->assertViewHas('totals', fn (array $totals): bool => $totals['total'] === 5
                && $totals['open'] === 1
                && $totals['pending'] === 1
                && $totals['in_progress'] === 1
                && $totals['resolved'] === 1
                && $totals['closed'] === 1);
    }

    public function test_the_dashboard_only_counts_tickets_the_viewer_can_see(): void
    {
        $this->makeTicket(['user_id' => $this->requester->id]);
        $this->makeTicket(['user_id' => $this->otherRequester->id]);

        $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totals', fn (array $totals): bool => $totals['total'] === 1);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertViewHas('totals', fn (array $totals): bool => $totals['total'] === 2);
    }

    public function test_reports_are_closed_to_agents_and_customers(): void
    {
        foreach ([$this->agent, $this->requester] as $user) {
            foreach (['reports.index', 'reports.volume', 'reports.sla'] as $route) {
                $this->actingAs($user)->get(route($route))->assertForbidden();
            }
        }
    }

    public function test_every_report_page_renders_for_an_administrator(): void
    {
        $this->makeTicket();

        foreach ([
            'reports.index',
            'reports.volume',
            'reports.resolution',
            'reports.agents',
            'reports.departments',
            'reports.sla',
            'reports.customers',
        ] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }
    }

    public function test_the_volume_report_only_counts_the_selected_period(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $this->makeTicket();
        $this->stamp($this->makeTicket(), Carbon::parse('2026-10-01 09:00:00'));

        $this->actingAs($this->admin)
            ->get(route('reports.volume', ['from' => '2026-12-01', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertViewHas('totals', fn (array $totals): bool => $totals['total'] === 1)
            ->assertViewHas('series', fn ($series): bool => $series->sum('created') === 1);
    }

    public function test_the_resolution_report_averages_the_time_to_resolve(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $this->stamp($this->makeTicket([
            'status' => TicketStatus::Resolved,
            'resolved_at' => Carbon::parse('2026-12-07 09:00:00'),
            'due_at' => Carbon::parse('2026-12-07 12:00:00'),
        ]), Carbon::parse('2026-12-07 08:00:00'));

        $this->stamp($this->makeTicket([
            'status' => TicketStatus::Resolved,
            'resolved_at' => Carbon::parse('2026-12-07 09:30:00'),
            'due_at' => Carbon::parse('2026-12-07 12:00:00'),
        ]), Carbon::parse('2026-12-07 06:30:00'));

        $this->actingAs($this->admin)
            ->get(route('reports.resolution', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertViewHas('report', fn (array $report): bool => $report['overall']['resolved'] === 2
                && $report['overall']['avg'] === 120
                && $report['overall']['median'] === 120
                && $report['overall']['compliance'] === 100);
    }

    public function test_the_agent_report_groups_resolved_tickets_by_agent(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        foreach ([1, 2] as $index) {
            $this->stamp($this->makeTicket([
                'assigned_to' => $this->agent->id,
                'status' => TicketStatus::Resolved,
                'resolved_at' => Carbon::parse('2026-12-07 09:00:00'),
                'due_at' => Carbon::parse('2026-12-07 12:00:00'),
            ]), Carbon::parse('2026-12-07 0'.$index.':00:00'));
        }

        $this->actingAs($this->admin)
            ->get(route('reports.agents', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertViewHas('agents', function ($agents): bool {
                $row = $agents->first();

                return $row !== null
                    && $row['name'] === 'Agent'
                    && $row['created'] === 2
                    && $row['resolved'] === 2;
            });
    }

    public function test_the_department_report_counts_intake_and_resolution(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $this->makeTicket();
        $this->makeTicket([
            'status' => TicketStatus::Resolved,
            'resolved_at' => Carbon::parse('2026-12-07 09:00:00'),
            'due_at' => Carbon::parse('2026-12-07 12:00:00'),
        ]);

        $this->actingAs($this->admin)
            ->get(route('reports.departments', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertViewHas('departments', function ($departments): bool {
                $row = $departments->firstWhere('name', 'IT');

                return $row !== null
                    && $row['created'] === 2
                    && $row['resolved'] === 1
                    && $row['compliance'] === 100;
            });
    }

    public function test_the_sla_report_measures_compliance_and_late_closures(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $this->stamp($this->makeTicket([
            'status' => TicketStatus::Resolved,
            'resolved_at' => Carbon::parse('2026-12-07 09:00:00'),
            'due_at' => Carbon::parse('2026-12-07 12:00:00'),
        ]), Carbon::parse('2026-12-07 07:00:00'));

        $this->stamp($this->makeTicket([
            'status' => TicketStatus::Resolved,
            'resolved_at' => Carbon::parse('2026-12-07 09:00:00'),
            'due_at' => Carbon::parse('2026-12-07 08:00:00'),
        ]), Carbon::parse('2026-12-07 07:00:00'));

        $this->actingAs($this->admin)
            ->get(route('reports.sla', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertViewHas('report', fn (array $report): bool => $report['overall']['compliance'] === 50
                && $report['overall']['on_time'] === 1
                && $report['breached_resolved'] === 1);
    }

    public function test_the_customer_report_counts_opened_tickets_and_replies(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));

        $first = $this->makeTicket();
        $this->makeTicket();

        TicketReply::query()->create([
            'ticket_id' => $first->id,
            'user_id' => $this->requester->id,
            'body' => 'Any update?',
            'is_internal' => false,
        ]);

        $this->actingAs($this->admin)
            ->get(route('reports.customers', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertViewHas('customers', function ($customers): bool {
                $row = $customers->firstWhere('name', 'Customer');

                return $row !== null
                    && $row['opened'] === 2
                    && $row['replies'] === 1;
            });
    }
}
