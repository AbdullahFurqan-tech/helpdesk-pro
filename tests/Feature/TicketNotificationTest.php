<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\ProcessNotificationJob;
use App\Jobs\SendEmailJob;
use App\Mail\TicketReceiptMail;
use App\Models\Category;
use App\Models\Department;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketStatusSetting;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketCreatedNotification;
use App\Support\TicketWorkflow;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class TicketNotificationTest extends TestCase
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
        ], $attributes));
    }

    public function test_a_new_ticket_queues_staff_notifications_and_a_receipt_email(): void
    {
        Queue::fake();

        $ticket = TicketWorkflow::create($this->requester, [
            'subject' => 'VPN is down',
            'description' => 'I cannot reach the office network.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::High->value,
        ]);

        Queue::assertPushedOn('notifications', ProcessNotificationJob::class, function (ProcessNotificationJob $job): bool {
            return $job->recipient->is($this->admin);
        });

        Queue::assertPushedOn('notifications', ProcessNotificationJob::class, function (ProcessNotificationJob $job): bool {
            return $job->recipient->is($this->agent);
        });

        // The requester never receives a "new ticket" notification about their own request.
        Queue::assertNotPushed(ProcessNotificationJob::class, function (ProcessNotificationJob $job): bool {
            return $job->recipient->is($this->requester);
        });

        Queue::assertPushedOn('notifications', SendEmailJob::class, function (SendEmailJob $job) use ($ticket): bool {
            return $job->recipient->is($this->requester)
                && $job->mailable instanceof TicketReceiptMail
                && $job->mailable->reference === $ticket->reference;
        });
    }

    public function test_the_notification_and_the_receipt_are_delivered_through_the_queue(): void
    {
        Mail::fake();

        $ticket = TicketWorkflow::create($this->requester, [
            'subject' => 'VPN is down',
            'description' => 'I cannot reach the office network.',
            'category_id' => $this->category->id,
            'priority' => TicketPriority::High->value,
        ]);

        $notification = $this->admin->notifications()->firstOrFail();

        $this->assertSame($ticket->id, $notification->data['ticket_id']);
        $this->assertSame($ticket->reference, $notification->data['reference']);
        $this->assertStringContainsString($ticket->reference, $notification->data['message']);
        $this->assertContains('database', (new TicketCreatedNotification(
            ticketId: $ticket->id,
            reference: $ticket->reference,
            subject: $ticket->subject,
            message: 'x',
        ))->via($this->admin));
        $this->assertNull($notification->read_at);

        Mail::assertSent(TicketReceiptMail::class, function (TicketReceiptMail $mail) use ($ticket): bool {
            return $mail->hasTo($this->requester->email)
                && $mail->reference === $ticket->reference;
        });

        $this->assertSame(0, $this->requester->notifications()->count());
    }

    public function test_a_staff_reply_notifies_the_customer(): void
    {
        Mail::fake();

        $ticket = $this->makeTicket();

        TicketWorkflow::reply($ticket, $this->agent, 'We are looking into it.');

        $notification = $this->requester->notifications()->firstOrFail();

        $this->assertStringContainsString('Agent replied', $notification->data['message']);
        $this->assertSame($ticket->id, $notification->data['ticket_id']);
        $this->assertSame(0, $this->agent->notifications()->count());
    }

    public function test_an_internal_note_never_reaches_the_customer(): void
    {
        $ticket = $this->makeTicket();

        TicketWorkflow::reply($ticket, $this->agent, 'Legacy VPN only.', internal: true);

        $this->assertSame(0, $this->requester->notifications()->count());
    }

    public function test_a_customer_reply_notifies_the_assigned_agent(): void
    {
        $ticket = $this->makeTicket();

        TicketWorkflow::assign($ticket, $this->agent, null, $this->admin);
        $this->agent->notifications()->delete();

        TicketWorkflow::reply($ticket->fresh(), $this->requester, 'Still broken, thanks.');

        $notification = $this->agent->notifications()->firstOrFail();

        $this->assertStringContainsString('Customer replied', $notification->data['message']);
    }

    public function test_an_unassigned_customer_reply_falls_back_to_the_administrators(): void
    {
        $ticket = $this->makeTicket();

        TicketWorkflow::reply($ticket, $this->requester, 'Any update on this?');

        $notification = $this->admin->notifications()->firstOrFail();

        $this->assertStringContainsString('Customer replied', $notification->data['message']);
    }

    public function test_assigning_a_ticket_notifies_only_the_assigned_agent(): void
    {
        $ticket = $this->makeTicket();

        TicketWorkflow::assign($ticket, $this->agent, null, $this->admin);

        $notification = $this->agent->notifications()->firstOrFail();

        $this->assertStringContainsString('assigned', $notification->data['message']);
        $this->assertSame(0, $this->requester->notifications()->count());

        // Assigning yourself is silent, and unassigning notifies nobody.
        $this->agent->notifications()->delete();

        TicketWorkflow::assign($ticket->fresh(), $this->agent, null, $this->agent);
        TicketWorkflow::assign($ticket->fresh(), null, null, $this->admin);

        $this->assertSame(0, $this->agent->notifications()->count());
    }

    public function test_a_status_change_notifies_the_customer_and_the_agent_but_not_the_actor(): void
    {
        $ticket = $this->makeTicket();
        TicketWorkflow::assign($ticket, $this->agent, null, $this->admin);

        $ticket->forceFill(['assigned_to' => $this->agent->id])->save();
        $this->requester->notifications()->delete();

        TicketWorkflow::changeStatus($ticket->fresh(), TicketStatus::Resolved, 'Fixed.', $this->admin);

        $notification = $this->requester->notifications()->firstOrFail();

        $this->assertStringContainsString('Resolved', $notification->data['message']);
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_a_requester_closing_a_ticket_notifies_the_agent(): void
    {
        $ticket = $this->makeTicket();
        $ticket->forceFill(['assigned_to' => $this->agent->id])->save();
        $this->agent->notifications()->delete();

        $this->actingAs($this->requester)
            ->post(route('tickets.close', $ticket))
            ->assertRedirect();

        $notification = $this->agent->notifications()->firstOrFail();

        $this->assertStringContainsString('Closed', $notification->data['message']);
    }

    public function test_a_disabled_account_is_skipped_and_failures_are_logged(): void
    {
        $ticket = $this->makeTicket();
        $this->agent->forceFill(['is_active' => false])->save();

        $notification = TicketAssignedNotification::for($ticket, $this->agent, $this->admin);

        (new ProcessNotificationJob($this->agent->fresh(), $notification))->handle();

        $this->assertSame(0, $this->agent->notifications()->count());

        Log::spy();

        (new ProcessNotificationJob($this->agent->fresh(), $notification))
            ->failed(new RuntimeException('SMTP is down'));

        Log::shouldHaveReceived('error')->once();
    }
}
