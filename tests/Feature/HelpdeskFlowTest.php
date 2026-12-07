<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Department;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\TicketStatusSetting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpdeskFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private User $requester;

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

        $department = Department::query()->create(['name' => 'IT', 'slug' => 'it', 'is_active' => true]);
        $this->category = Category::query()->create([
            'department_id' => $department->id,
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

    public function test_screens_render_for_each_role(): void
    {
        $ticket = Ticket::query()->create([
            'subject' => 'Printer jam',
            'description' => 'It jams.',
            'user_id' => $this->requester->id,
            'category_id' => $this->category->id,
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Medium,
        ]);

        foreach ([
            'dashboard',
            'tickets.index',
            'tickets.create',
            'departments.index',
            'categories.index',
            'team.index',
            'users.index',
            'users.create',
            'analytics.index',
            'audit.index',
            'settings.priorities',
            'settings.statuses',
            'settings.sla',
            'settings.tags',
        ] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }

        $this->actingAs($this->admin)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($this->admin)->get(route('users.show', $this->requester))->assertOk();
        $this->actingAs($this->admin)->get(route('users.edit', $this->agent))->assertOk();
        $this->actingAs($this->admin)->get(route('departments.create'))->assertOk();

        $this->actingAs($this->requester)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($this->requester)->get(route('users.index'))->assertForbidden();
        $this->actingAs($this->requester)->get(route('analytics.index'))->assertForbidden();
    }

    public function test_customer_can_open_reply_close_and_reopen_a_ticket(): void
    {
        $response = $this->actingAs($this->requester)->post(route('tickets.store'), [
            'subject' => 'Laptop will not boot',
            'description' => 'Nothing happens when I press power.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::High->value,
            'attachments' => [UploadedFile::fake()->create('screen.png', 40, 'image/png')],
        ]);

        $ticket = Ticket::query()->firstOrFail();

        $response->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame($this->requester->id, $ticket->user_id);
        $this->assertNotNull($ticket->due_at);
        $this->assertCount(1, $ticket->attachments);
        $this->assertDatabaseHas('audit_logs', ['event' => 'ticket.created']);

        $this->actingAs($this->requester)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'Any update?'])
            ->assertRedirect();

        $this->assertSame(1, TicketReply::query()->count());

        $this->actingAs($this->requester)->post(route('tickets.close', $ticket))->assertRedirect();
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);

        $this->actingAs($this->requester)->post(route('tickets.reopen', $ticket))->assertRedirect();
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_agent_can_reply_with_internal_note_and_triage_the_ticket(): void
    {
        $ticket = Ticket::query()->create([
            'subject' => 'VPN down',
            'description' => 'Cannot connect.',
            'user_id' => $this->requester->id,
            'category_id' => $this->category->id,
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Medium,
        ]);

        $this->actingAs($this->agent)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'Investigating.', 'is_internal' => 1])
            ->assertRedirect();

        $this->assertTrue((bool) TicketReply::query()->firstOrFail()->is_internal);
        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);

        // An internal note is not a response to the requester.
        $this->assertNull($ticket->fresh()->first_response_at);

        $this->actingAs($this->agent)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'We are on it.'])
            ->assertRedirect();

        $this->assertNotNull($ticket->fresh()->first_response_at);

        $this->actingAs($this->requester)->get(route('tickets.show', $ticket))
            ->assertDontSee('Investigating.');

        $this->actingAs($this->agent)
            ->patch(route('tickets.priority', $ticket), ['priority' => TicketPriority::Urgent->value])
            ->assertRedirect();

        $this->assertSame(TicketPriority::Urgent, $ticket->fresh()->priority);

        // Phase 3: routing is an administrator capability, not an agent one.
        $this->actingAs($this->agent)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $this->agent->id, 'note' => 'Mine'])
            ->assertForbidden();

        $this->assertNull($ticket->fresh()->assigned_to);

        $this->actingAs($this->admin)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $this->agent->id, 'note' => 'Mine'])
            ->assertRedirect();

        $this->assertSame($this->agent->id, $ticket->fresh()->assigned_to);

        $this->actingAs($this->agent)
            ->patch(route('tickets.tags', $ticket), ['tags' => 'network, escalation'])
            ->assertRedirect();

        $this->assertSame(2, Tag::query()->count());
        $this->assertSame(2, $ticket->fresh()->tags->count());

        $this->actingAs($this->agent)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::Resolved->value, 'note' => 'Fixed'])
            ->assertRedirect();

        $this->assertSame(TicketStatus::Resolved, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->resolved_at);
        $this->assertGreaterThanOrEqual(4, AuditLog::query()->count());
    }

    public function test_agents_can_manage_catalogues_and_settings(): void
    {
        $this->actingAs($this->admin)
            ->post(route('departments.store'), ['name' => 'Billing', 'is_active' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('departments', ['name' => 'Billing', 'slug' => 'billing']);

        $this->actingAs($this->admin)
            ->post(route('categories.store'), ['name' => 'Refunds', 'is_active' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Refunds']);

        $this->actingAs($this->admin)
            ->post(route('settings.sla.store'), [
                'name' => 'VIP',
                'priority' => TicketPriority::Urgent->value,
                'first_response_hours' => 1,
                'resolution_hours' => 4,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sla_rules', ['name' => 'VIP']);

        $this->actingAs($this->admin)
            ->post(route('settings.tags.store'), ['name' => 'vip', 'color' => 'violet'])
            ->assertRedirect();

        $this->assertDatabaseHas('tags', ['slug' => 'vip']);

        $this->actingAs($this->admin)
            ->patch(route('settings.priorities.update', Priority::query()->firstOrFail()), [
                'first_response_hours' => 2,
                'resolution_hours' => 20,
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(20, Priority::query()->firstOrFail()->resolution_hours);

        $this->actingAs($this->admin)
            ->post(route('users.store'), [
                'name' => 'New Agent',
                'email' => 'new.agent@test.test',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role_id' => Role::query()->where('name', Role::AGENT)->value('id'),
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'new.agent@test.test']);
    }
}
