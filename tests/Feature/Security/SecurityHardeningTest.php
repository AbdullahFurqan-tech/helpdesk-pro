<?php

namespace Tests\Feature\Security;

use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use Database\Seeders\PrioritySeeder;
use Database\Seeders\TicketStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Volt\Volt;
use Tests\TestCase;

/**
 * Phase 11: the security properties the application promises.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private User $requester;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PrioritySeeder::class, TicketStatusSeeder::class]);

        $department = Department::factory()->create();
        $this->category = Category::factory()->create(['department_id' => $department->id]);

        $this->admin = User::factory()->admin()->create();
        $this->agent = User::factory()->agent()->create(['department_id' => $department->id]);
        $this->requester = User::factory()->requester()->create(['department_id' => $department->id]);

        Ticket::factory()->count(3)->open()->create([
            'user_id' => $this->requester->id,
            'department_id' => $department->id,
            'category_id' => $this->category->id,
            'assigned_to' => $this->agent->id,
        ]);
    }

    public function test_api_post_does_not_require_a_csrf_token(): void
    {
        // A 401, not a 419: the API is outside the web middleware group.
        $this->postJson('/api/v1/tickets', [])->assertStatus(401);
    }

    public function test_api_is_rate_limited_per_user(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($this->admin)->getJson('/api/v1/tickets')->assertOk();
        }

        $this->actingAs($this->admin)
            ->getJson('/api/v1/tickets')
            ->assertStatus(429);
    }

    public function test_per_page_is_clamped(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/tickets?per_page=100000');

        $response->assertOk();

        $this->assertLessThanOrEqual(100, $response->json('meta.per_page'));
        $this->assertLessThanOrEqual(100, count($response->json('data')));
    }

    public function test_api_ignores_a_planted_requester_id(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/tickets', [
                'subject' => 'Mass assignment attempt',
                'description' => 'The requester must come from the token.',
                'category_id' => $this->category->id,
                'priority' => TicketPriority::Medium->value,
                'user_id' => $this->requester->id,
                'is_active' => false,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.user_id', $this->admin->id);

        $this->assertDatabaseHas('tickets', [
            'subject' => 'Mass assignment attempt',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_requester_cannot_read_another_customers_ticket_over_the_api(): void
    {
        $ticket = Ticket::factory()->open()->create([
            'user_id' => $this->admin->id,
            'department_id' => $this->category->department_id,
            'category_id' => $this->category->id,
        ]);

        $this->actingAs($this->requester)
            ->getJson("/api/v1/tickets/{$ticket->id}")
            ->assertStatus(403);
    }

    public function test_requester_cannot_open_another_customers_ticket_page(): void
    {
        $ticket = Ticket::factory()->open()->create([
            'user_id' => $this->admin->id,
            'department_id' => $this->category->department_id,
            'category_id' => $this->category->id,
        ]);

        $this->actingAs($this->requester)
            ->get("/tickets/{$ticket->id}")
            ->assertStatus(403);
    }

    public function test_agent_cannot_read_a_colleagues_assigned_ticket(): void
    {
        $colleague = User::factory()->agent()->create();
        $ticket = Ticket::factory()->assignedTo($colleague)->create([
            'user_id' => $this->requester->id,
            'department_id' => $this->category->department_id,
            'category_id' => $this->category->id,
        ]);

        $this->actingAs($this->agent)
            ->get("/tickets/{$ticket->id}")
            ->assertStatus(403);
    }

    public function test_requester_cannot_mark_a_reply_as_internal_over_the_api(): void
    {
        $ticket = Ticket::query()->where('user_id', $this->requester->id)->firstOrFail();

        $this->actingAs($this->requester)
            ->postJson("/api/v1/tickets/{$ticket->id}/replies", [
                'body' => 'Hidden note attempt',
                'is_internal' => true,
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('ticket_replies', ['body' => 'Hidden note attempt']);
    }

    public function test_requester_cannot_download_an_attachment_from_another_ticket(): void
    {
        $ticket = Ticket::factory()->open()->create([
            'user_id' => $this->admin->id,
            'department_id' => $this->category->department_id,
            'category_id' => $this->category->id,
        ]);

        $attachment = TicketAttachment::query()->create([
            'ticket_id' => $ticket->id,
            'uploaded_by' => $this->admin->id,
            'file_name' => 'private.pdf',
            'file_path' => 'tickets/private.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
        ]);

        $this->actingAs($this->requester)
            ->get("/tickets/{$ticket->id}/attachments/{$attachment->id}")
            ->assertStatus(403);

        // A guest is sent to the sign-in page instead of reaching the file.
        auth()->logout();
        $this->get("/tickets/{$ticket->id}/attachments/{$attachment->id}")
            ->assertRedirect('/login');
    }

    public function test_deactivated_account_loses_api_access(): void
    {
        $this->admin->forceFill(['is_active' => false])->save();

        $this->actingAs($this->admin)
            ->getJson('/api/v1/tickets')
            ->assertStatus(403)
            ->assertJsonPath(
                'message',
                'This account has been deactivated. Contact an administrator.',
            );
    }

    public function test_short_public_registration_creates_only_requesters(): void
    {
        $component = Volt::test('pages.auth.register')
            ->set('name', 'Security Probe')
            ->set('email', 'probe@example.test')
            ->set('password', 'password')
            ->set('password_confirmation', 'password');

        $component->call('register');

        $user = User::query()->firstWhere('email', 'probe@example.test');

        $this->assertNotNull($user);
        $this->assertSame(Role::REQUESTER, $user->role?->name);
        $this->assertFalse($user->canManageTickets());
    }

    public function test_ticket_creation_rejects_an_executable_upload(): void
    {
        $response = $this->actingAs($this->requester)->post('/tickets', [
            'subject' => 'Executable upload',
            'description' => 'A PHP file must never pass validation.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::Medium->value,
            'attachments' => [
                UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
            ],
        ]);

        $response->assertSessionHasErrors('attachments.0');
        $this->assertDatabaseMissing('tickets', ['subject' => 'Executable upload']);
    }

    public function test_ticket_creation_rejects_an_oversized_upload(): void
    {
        $response = $this->actingAs($this->requester)->post('/tickets', [
            'subject' => 'Oversized upload',
            'description' => 'The size limit applies before the file is stored.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::Medium->value,
            'attachments' => [
                UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf'),
            ],
        ]);

        $response->assertSessionHasErrors('attachments.0');
    }

    public function test_ticket_subject_is_escaped_in_the_page(): void
    {
        $ticket = Ticket::factory()->open()->create([
            'subject' => '<script>alert(1)</script>',
            'description' => 'Escaping check.',
            'user_id' => $this->requester->id,
            'department_id' => $this->category->department_id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->requester)->get("/tickets/{$ticket->id}");

        $response->assertOk();
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_api_tokens_expire_by_configuration(): void
    {
        $this->assertGreaterThan(0, (int) config('sanctum.expiration'));
    }
}
