<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketStatusSetting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketManagementTest extends TestCase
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

        Storage::fake('public');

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
        $this->agent = $this->makeUser('Agent', 'agent@test.test', Role::AGENT);
        $this->requester = $this->makeUser('Customer', 'customer@test.test', Role::REQUESTER);
    }

    private function makeUser(string $name, string $email, string $role): User
    {
        $roleId = Role::query()->where('name', $role)->value('id');

        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role_id' => $roleId,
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

    public function test_customer_creates_a_ticket_with_every_field_and_attachment(): void
    {
        $response = $this->actingAs($this->requester)->post(route('tickets.store'), [
            'subject' => 'Laptop will not boot',
            'description' => 'Nothing happens when I press power.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::Urgent->value,
            'attachments' => [UploadedFile::fake()->create('screen.png', 40, 'image/png')],
        ]);

        $ticket = Ticket::query()->firstOrFail();

        $response->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame('Laptop will not boot', $ticket->subject);
        $this->assertSame($this->requester->id, $ticket->user_id);
        $this->assertSame($this->category->id, $ticket->category_id);
        $this->assertSame($this->department->id, $ticket->department_id);
        $this->assertSame(TicketPriority::Urgent, $ticket->priority);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertCount(1, $ticket->attachments);
    }

    public function test_ticket_listing_only_shows_tickets_the_user_may_read(): void
    {
        $own = $this->makeTicket(['subject' => 'My own ticket']);
        $other = $this->makeTicket(['subject' => 'Someone else', 'user_id' => $this->agent->id]);

        $this->actingAs($this->requester)->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('My own ticket')
            ->assertDontSee('Someone else');

        $this->actingAs($this->requester)->get(route('tickets.show', $other))->assertForbidden();
        $this->actingAs($this->requester)->get(route('tickets.show', $own))->assertOk();
    }

    public function test_admin_assigns_a_ticket_to_an_agent_and_records_history(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $this->agent->id])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $this->agent->id, 'note' => 'Routing'])
            ->assertRedirect();

        $this->assertSame($this->agent->id, $ticket->fresh()->assigned_to);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'user_id' => $this->agent->id,
            'assigned_by' => $this->admin->id,
        ]);
    }

    public function test_agent_changes_status_and_priority(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::InProgress->value])
            ->assertRedirect();

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);

        $this->actingAs($this->agent)
            ->patch(route('tickets.priority', $ticket), ['priority' => TicketPriority::High->value])
            ->assertRedirect();

        $this->assertSame(TicketPriority::High, $ticket->fresh()->priority);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'to_status' => TicketStatus::InProgress->value,
        ]);
    }

    public function test_admin_routes_a_ticket_to_another_department(): void
    {
        $billing = Department::query()->create(['name' => 'Billing', 'slug' => 'billing', 'is_active' => true]);
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester)
            ->patch(route('tickets.department', $ticket), ['department_id' => $billing->id])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->patch(route('tickets.department', $ticket), ['department_id' => $billing->id])
            ->assertRedirect();

        $this->assertSame($billing->id, $ticket->fresh()->department_id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'ticket.department']);

        // A ticket can be routed back to no department.
        $this->actingAs($this->admin)
            ->patch(route('tickets.department', $ticket), ['department_id' => null])
            ->assertRedirect();

        $this->assertNull($ticket->fresh()->department_id);
    }

    public function test_customer_cannot_triage_a_ticket(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::Closed->value])
            ->assertForbidden();

        $this->actingAs($this->requester)
            ->patch(route('tickets.priority', $ticket), ['priority' => TicketPriority::Urgent->value])
            ->assertForbidden();
    }
}
