<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\TicketConversation;
use App\Models\Category;
use App\Models\Department;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Models\TicketStatusSetting;
use App\Models\User;
use App\Support\TicketAttachments;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TicketConversationTest extends TestCase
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

        Storage::fake('local');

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
        $this->otherRequester = $this->makeUser('Other customer', 'other@test.test', Role::REQUESTER);
    }

    private function makeUser(string $name, string $email, string $role): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role_id' => Role::query()->where('name', $role)->value('id'),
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

    public function test_a_customer_starts_the_conversation_with_an_attachment(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Screenshot of the error attached.')
            ->set('attachments', [UploadedFile::fake()->create('screen shot.png', 24, 'image/png')])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('body', '')
            ->assertSet('attachments', [])
            ->assertDispatched('ticket-updated');

        $reply = TicketReply::query()->firstOrFail();

        $this->assertFalse($reply->is_internal);
        $this->assertSame($this->requester->id, $reply->user_id);
        $this->assertCount(1, $reply->attachments);

        $attachment = $reply->attachments->first();

        $this->assertSame('screen shot.png', $attachment->file_name);
        $this->assertSame($ticket->id, $attachment->ticket_id);
        $this->assertSame($this->requester->id, $attachment->uploaded_by);

        // The path is random and namespaced by ticket, never the uploader's name.
        $this->assertStringStartsWith('tickets/'.$ticket->id.'/', $attachment->file_path);
        $this->assertStringNotContainsString('screen shot', $attachment->file_path);

        Storage::disk('local')->assertExists($attachment->file_path);
        Storage::disk('public')->assertMissing($attachment->file_path);

        $this->assertDatabaseHas('audit_logs', ['event' => 'ticket.replied']);
    }

    public function test_an_agent_reply_claims_the_ticket_and_records_the_first_response(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'We are looking into it.')
            ->call('save')
            ->assertHasNoErrors();

        $ticket->refresh();

        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertNotNull($ticket->first_response_at);
        $this->assertNotNull($ticket->last_reply_at);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'to_status' => TicketStatus::InProgress->value,
            'note' => 'Reply from support.',
        ]);
    }

    public function test_an_internal_note_is_not_a_first_response(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Customer is on the legacy VPN.')
            ->set('is_internal', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue((bool) TicketReply::query()->firstOrFail()->is_internal);
        $this->assertNull($ticket->fresh()->first_response_at);
    }

    public function test_a_requester_cannot_write_an_internal_note(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Sneaky note')
            ->set('is_internal', true)
            ->call('save')
            ->assertForbidden();

        $this->assertSame(0, TicketReply::query()->count());
    }

    public function test_internal_notes_and_their_files_stay_hidden_from_the_requester(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Internal diagnostics only.')
            ->set('is_internal', true)
            ->set('attachments', [UploadedFile::fake()->create('diagnostics.pdf', 12, 'application/pdf')])
            ->call('save')
            ->assertHasNoErrors();

        $note = TicketReply::query()->firstOrFail();
        $attachment = $note->attachments->first();

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->assertDontSee('Internal diagnostics only.')
            ->assertDontSee('diagnostics.pdf');

        $this->get(route('tickets.attachments.download', [$ticket, $attachment]))
            ->assertForbidden();

        $this->actingAs($this->agent);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->assertSee('Internal diagnostics only.');

        $this->get(route('tickets.attachments.download', [$ticket, $attachment]))
            ->assertOk();
    }

    public function test_attachments_are_only_downloadable_with_the_ticket(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Invoice attached.')
            ->set('attachments', [UploadedFile::fake()->create('invoice.pdf', 20, 'application/pdf')])
            ->call('save')
            ->assertHasNoErrors();

        $attachment = TicketAttachment::query()->firstOrFail();

        $this->get(route('tickets.attachments.download', [$ticket, $attachment]))
            ->assertOk()
            ->assertDownload('invoice.pdf');

        $this->actingAs($this->otherRequester);

        $this->get(route('tickets.attachments.download', [$ticket, $attachment]))
            ->assertForbidden();

        // The attachment cannot be reached through someone else's ticket either.
        $otherTicket = $this->makeTicket(['subject' => 'Unrelated', 'user_id' => $this->otherRequester->id]);

        $this->actingAs($this->otherRequester);

        $this->get(route('tickets.attachments.download', [$otherTicket, $attachment]))
            ->assertNotFound();
    }

    public function test_the_uploader_can_delete_an_attachment_but_nobody_else_can(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Log attached.')
            ->set('attachments', [UploadedFile::fake()->create('error-log.txt', 8, 'text/plain')])
            ->call('save');

        $attachment = TicketAttachment::query()->firstOrFail();
        $path = $attachment->file_path;

        $this->actingAs($this->otherRequester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->call('deleteAttachment', $attachment->id)
            ->assertForbidden();

        $this->assertDatabaseHas('ticket_attachments', ['id' => $attachment->id]);

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->call('deleteAttachment', $attachment->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('ticket_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_staff_can_remove_an_attachment_from_a_thread(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Old screenshot.')
            ->set('attachments', [UploadedFile::fake()->create('old.png', 10, 'image/png')])
            ->call('save');

        $attachment = TicketAttachment::query()->firstOrFail();

        $this->actingAs($this->agent);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->call('deleteAttachment', $attachment->id);

        $this->assertDatabaseMissing('ticket_attachments', ['id' => $attachment->id]);
    }

    public function test_a_settled_ticket_keeps_its_attachments(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Final evidence.')
            ->set('attachments', [UploadedFile::fake()->create('evidence.pdf', 14, 'application/pdf')])
            ->call('save');

        $ticket->forceFill(['status' => TicketStatus::Closed, 'closed_at' => now()])->save();

        $attachment = TicketAttachment::query()->firstOrFail();

        Livewire::test(TicketConversation::class, ['ticket' => $ticket->fresh()])
            ->call('deleteAttachment', $attachment->id)
            ->assertForbidden();

        $this->assertDatabaseHas('ticket_attachments', ['id' => $attachment->id]);
    }

    public function test_dangerous_oversized_and_excessive_files_are_rejected(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->requester);

        // An executable disguised as an upload.
        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Payload')
            ->set('attachments', [UploadedFile::fake()->create('shell.php', 4, 'application/x-php')])
            ->assertHasErrors(['attachments.0']);

        // Beyond the configured size.
        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Huge')
            ->set('attachments', [UploadedFile::fake()->create('scan.pdf', 11 * 1024, 'application/pdf')])
            ->assertHasErrors(['attachments.0']);

        // More files than one reply may carry.
        $files = [];

        for ($index = 0; $index < TicketAttachments::maxFiles() + 1; $index++) {
            $files[] = UploadedFile::fake()->create('page-'.$index.'.png', 8, 'image/png');
        }

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'Too many')
            ->set('attachments', $files)
            ->assertHasErrors(['attachments']);

        $this->assertSame(0, TicketReply::query()->count());
        $this->assertSame(0, TicketAttachment::query()->count());
    }

    public function test_a_closed_ticket_cannot_be_replied_to(): void
    {
        $ticket = $this->makeTicket([
            'status' => TicketStatus::Closed,
            'closed_at' => now(),
        ]);

        $this->actingAs($this->requester);

        Livewire::test(TicketConversation::class, ['ticket' => $ticket])
            ->set('body', 'One more thing')
            ->call('save')
            ->assertHasErrors(['body']);

        $this->assertSame(0, TicketReply::query()->count());
    }

    public function test_file_names_are_neutralised_before_they_are_stored(): void
    {
        $this->assertSame('invoice.pdf', TicketAttachments::safeName('..\\..\\etc/invoice.pdf'));
        $this->assertSame('invoice.pdf', TicketAttachments::safeName('C:\\temp\\invoice.pdf'));
        $this->assertSame('htaccess', TicketAttachments::safeName('.htaccess'));
        $this->assertSame('error log2.txt', TicketAttachments::safeName("error log\x07:2.txt"));
        $this->assertSame('file', TicketAttachments::safeName('...'));
    }
}
