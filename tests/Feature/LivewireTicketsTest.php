<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\TicketAssignment;
use App\Livewire\Tickets\TicketCreate;
use App\Livewire\Tickets\TicketFilters;
use App\Livewire\Tickets\TicketList;
use App\Livewire\Tickets\TicketSearch;
use App\Livewire\Tickets\TicketStatus as TicketStatusPanel;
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
use Livewire\Livewire;
use Tests\TestCase;

class LivewireTicketsTest extends TestCase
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

    public function test_the_list_only_shows_tickets_the_user_may_read(): void
    {
        $this->makeTicket(['subject' => 'My own ticket']);
        $this->makeTicket(['subject' => 'Someone else', 'user_id' => $this->agent->id]);

        $this->actingAs($this->requester);

        Livewire::test(TicketList::class)
            ->assertSee('My own ticket')
            ->assertDontSee('Someone else');
    }

    public function test_the_list_searches_and_filters_tickets(): void
    {
        $this->makeTicket(['subject' => 'Laptop will not boot']);
        $this->makeTicket([
            'subject' => 'Invoice copy',
            'status' => TicketStatus::Pending,
            'priority' => TicketPriority::Urgent,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(TicketList::class)
            ->set('search', 'invoice')
            ->assertSee('Invoice copy')
            ->assertDontSee('Laptop will not boot')
            ->set('search', '')
            ->set('status', TicketStatus::Pending->value)
            ->assertSee('Invoice copy')
            ->assertDontSee('Laptop will not boot')
            ->set('priority', TicketPriority::High->value)
            ->assertSee(__('No tickets match these filters'));
    }

    public function test_the_sort_control_orders_the_queue(): void
    {
        $old = $this->makeTicket(['subject' => 'Older request']);
        $old->forceFill(['created_at' => now()->subDays(3)])->saveQuietly();

        $this->makeTicket(['subject' => 'Newer request']);

        $this->actingAs($this->admin);

        Livewire::test(TicketList::class)
            ->set('sort', 'oldest')
            ->assertSeeInOrder(['Older request', 'Newer request'])
            ->set('sort', 'newest')
            ->assertSeeInOrder(['Newer request', 'Older request']);
    }

    public function test_the_search_and_filter_components_report_their_state(): void
    {
        Livewire::test(TicketSearch::class)
            ->set('search', 'laptop')
            ->assertDispatched('ticket-search-updated', search: 'laptop');

        Livewire::test(TicketFilters::class)
            ->set('status', TicketStatus::Open->value)
            ->assertDispatched('ticket-filters-updated');
    }

    public function test_an_agent_updates_status_and_priority_without_a_reload(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent);

        Livewire::test(TicketStatusPanel::class, ['ticket' => $ticket])
            ->assertSet('status', TicketStatus::Open->value)
            ->set('status', TicketStatus::InProgress->value)
            ->set('priority', TicketPriority::High->value)
            ->set('note', 'Picked up')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('ticket-updated');

        $ticket->refresh();

        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'to_status' => TicketStatus::InProgress->value,
            'note' => 'Picked up',
        ]);
    }

    public function test_a_requester_cannot_use_the_status_component(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester);

        Livewire::test(TicketStatusPanel::class, ['ticket' => $ticket])
            ->set('status', TicketStatus::Closed->value)
            ->call('save')
            ->assertForbidden();

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_an_admin_assigns_and_routes_a_ticket_from_the_component(): void
    {
        $billing = Department::query()->create(['name' => 'Billing', 'slug' => 'billing', 'is_active' => true]);
        $ticket = $this->makeTicket();

        $this->actingAs($this->admin);

        Livewire::test(TicketAssignment::class, ['ticket' => $ticket])
            ->set('assigned_to', (string) $this->agent->id)
            ->set('department_id', (string) $billing->id)
            ->set('note', 'Routing to billing')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('ticket-updated');

        $ticket->refresh();

        $this->assertSame($this->agent->id, $ticket->assigned_to);
        $this->assertSame($billing->id, $ticket->department_id);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'user_id' => $this->agent->id,
            'assigned_by' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'ticket.department']);
    }

    public function test_an_agent_cannot_use_the_assignment_component(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent);

        Livewire::test(TicketAssignment::class, ['ticket' => $ticket])
            ->set('assigned_to', (string) $this->agent->id)
            ->call('save')
            ->assertForbidden();

        $this->assertNull($ticket->fresh()->assigned_to);
    }

    public function test_a_customer_creates_a_ticket_with_an_attachment(): void
    {
        $this->actingAs($this->requester);

        Livewire::test(TicketCreate::class)
            ->assertSet('priority', TicketPriority::Medium->value)
            ->set('subject', 'Laptop will not boot')
            ->set('description', 'Nothing happens when I press power.')
            ->set('category_id', (string) $this->category->id)
            ->set('priority', TicketPriority::Urgent->value)
            ->set('attachments', [UploadedFile::fake()->create('screen.png', 40, 'image/png')])
            ->call('save')
            ->assertHasNoErrors();

        $ticket = Ticket::query()->firstOrFail();

        $this->assertSame('Laptop will not boot', $ticket->subject);
        $this->assertSame($this->requester->id, $ticket->user_id);
        $this->assertSame($this->department->id, $ticket->department_id);
        $this->assertSame(TicketPriority::Urgent, $ticket->priority);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertCount(1, $ticket->attachments);
    }

    public function test_the_create_form_requires_the_essential_fields(): void
    {
        $this->actingAs($this->requester);

        Livewire::test(TicketCreate::class)
            ->call('save')
            ->assertHasErrors(['subject', 'description', 'category_id']);

        $this->assertSame(0, Ticket::query()->count());
    }
}
