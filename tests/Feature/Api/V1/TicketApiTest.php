<?php

namespace Tests\Feature\Api\V1;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $requester;

    private Department $department;

    private Category $category;

    private Ticket $requesterTicket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->user = User::firstWhere('email', 'admin@helpdesk.test');
        $this->requester = User::firstWhere('email', 'requester@helpdesk.test');
        $this->department = Department::first();
        $this->category = Category::firstWhere('department_id', $this->department->id);

        // A ticket the requester owns, so the policy answers are predictable.
        $this->requesterTicket = Ticket::query()->create([
            'subject' => 'Requester ticket',
            'description' => 'Opened by the requester.',
            'user_id' => $this->requester->id,
            'department_id' => $this->department->id,
            'category_id' => $this->category->id,
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Medium,
        ]);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/v1/tickets');

        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_tickets_index_paginates_visible_tickets(): void
    {
        $response = $this->actingAs($this->user)->getJson('/api/v1/tickets');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'reference',
                        'subject',
                        'status',
                        'priority',
                        'user_id',
                        'assigned_to',
                        'department_id',
                        'category_id',
                    ],
                ],
            ])
            ->assertJsonCount(25, 'data')
            ->assertJsonPath('meta.total', Ticket::count());

        $this->assertIsArray($response->json('meta'));
        $this->assertIsArray($response->json('links'));
    }

    public function test_tickets_index_respects_view_scope(): void
    {
        $response = $this->actingAs($this->requester)->getJson('/api/v1/tickets');

        $response->assertStatus(200)
            ->assertJsonPath(
                'meta.total',
                Ticket::query()->where('user_id', $this->requester->id)->count(),
            );

        collect($response->json('data'))->each(function (array $ticket): void {
            $this->assertSame($this->requester->id, $ticket['user_id']);
        });
    }

    public function test_tickets_index_merges_pagination_params(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/tickets?page=1&per_page=1');

        $response->assertStatus(200);

        $this->assertCount(1, $response->json('data'));
        $this->assertNotNull($response->json('links.next'));
    }

    public function test_ticket_show_returns_populated_ticket(): void
    {
        $ticket = $this->requesterTicket;

        $response = $this->actingAs($this->user)->getJson("/api/v1/tickets/{$ticket->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.subject', $ticket->subject)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'reference',
                    'subject',
                    'description',
                    'status',
                    'priority',
                    'requester',
                    'agent',
                    'department',
                    'category',
                    'latestReply',
                ],
            ]);
    }

    public function test_ticket_show_forbidden_for_unauthorized_user(): void
    {
        $otherTicket = Ticket::query()
            ->where('user_id', '!=', $this->requester->id)
            ->firstOrFail();

        $response = $this->actingAs($this->requester)->getJson("/api/v1/tickets/{$otherTicket->id}");

        $response->assertStatus(403);
    }

    public function test_ticket_show_not_found_for_missing_ticket(): void
    {
        $response = $this->actingAs($this->user)->getJson('/api/v1/tickets/999999');

        $response->assertStatus(404);
    }

    public function test_replies_returns_only_public_for_requesters(): void
    {
        $ticket = $this->requesterTicket;

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $this->user->id,
            'body' => 'Internal note',
            'is_internal' => true,
        ]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $ticket->user_id,
            'body' => 'Public reply',
            'is_internal' => false,
        ]);

        $response = $this->actingAs($this->requester)->getJson("/api/v1/tickets/{$ticket->id}/replies");

        $response->assertStatus(200);

        $this->assertCount(1, $response->json('data'));
        $this->assertFalse($response->json('data.0.is_internal'));
    }

    public function test_replies_include_internal_notes_for_staff(): void
    {
        $ticket = $this->requesterTicket;

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $this->user->id,
            'body' => 'Internal note',
            'is_internal' => true,
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/v1/tickets/{$ticket->id}/replies");

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_store_reply_returns_created_reply(): void
    {
        $ticket = $this->requesterTicket;

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/tickets/{$ticket->id}/replies", [
                'body' => 'Api reply',
                'is_internal' => false,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.body', 'Api reply')
            ->assertJsonPath('data.is_internal', false)
            ->assertJsonStructure(['data' => ['id', 'body', 'is_internal', 'author']]);

        $this->assertDatabaseHas('ticket_replies', [
            'ticket_id' => $ticket->id,
            'body' => 'Api reply',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_store_reply_forbidden_for_unauthorized_user(): void
    {
        $otherTicket = Ticket::query()
            ->where('user_id', '!=', $this->requester->id)
            ->firstOrFail();

        $response = $this->actingAs($this->requester)
            ->postJson("/api/v1/tickets/{$otherTicket->id}/replies", [
                'body' => 'Should not work',
            ]);

        $response->assertStatus(403);
    }

    public function test_store_reply_for_closed_ticket_returns_422(): void
    {
        $ticket = $this->requesterTicket;

        $ticket->forceFill([
            'status' => TicketStatus::Closed,
            'closed_at' => now(),
        ])->save();

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/tickets/{$ticket->id}/replies", [
                'body' => 'Late reply',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'This ticket is closed. Reopen it before adding a reply.');
    }

    public function test_store_ticket_creates_ticket_for_authorized_user(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/tickets', [
                'subject' => 'Api ticket',
                'description' => 'Created by the API.',
                'category_id' => $this->category->id,
                'priority' => TicketPriority::Medium->value,
                'department_id' => $this->department->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.subject', 'Api ticket')
            ->assertJsonPath('data.priority', TicketPriority::Medium->value)
            ->assertJsonPath('data.category_id', $this->category->id)
            ->assertJsonPath('data.user_id', $this->user->id);

        $this->assertDatabaseHas('tickets', [
            'subject' => 'Api ticket',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_store_ticket_forbidden_for_unauthorized_user(): void
    {
        $role = Role::query()->create([
            'name' => 'observer',
            'label' => 'Observer',
        ]);

        $viewer = User::factory()->create([
            'role_id' => $role->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($viewer)
            ->postJson('/api/v1/tickets', [
                'subject' => 'Should not work',
                'description' => 'Nowhere',
                'category_id' => $this->category->id,
                'priority' => TicketPriority::Medium->value,
            ]);

        $response->assertStatus(403);
    }

    public function test_store_ticket_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/tickets', ['subject' => '']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['subject', 'description', 'category_id', 'priority']);
    }

    public function test_store_ticket_validates_priority_is_allowed(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/tickets', [
                'subject' => 'Bad priority',
                'description' => 'Nope',
                'category_id' => $this->category->id,
                'priority' => 'nope',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_categories_index_paginates(): void
    {
        $response = $this->actingAs($this->user)->getJson('/api/v1/categories');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'department',
                        'tickets_count',
                    ],
                ],
            ])
            ->assertJsonCount(min(25, Category::count()), 'data');
    }

    public function test_categories_index_filters_by_department(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/categories?department={$this->department->id}");

        $response->assertStatus(200);

        collect($response->json('data'))->each(function (array $category): void {
            $this->assertEquals($this->department->id, $category['department_id']);
        });
    }

    public function test_departments_index_paginates(): void
    {
        $response = $this->actingAs($this->user)->getJson('/api/v1/departments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'users_count',
                        'categories_count',
                        'tickets_count',
                    ],
                ],
            ])
            ->assertJsonCount(min(25, Department::count()), 'data');
    }
}
