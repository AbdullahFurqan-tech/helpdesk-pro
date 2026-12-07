<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Role;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Support\SlaTracker;
use App\Support\TicketMeta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HelpdeskSeeder extends Seeder
{
    /**
     * Realistic subject lines for generated tickets.
     *
     * @var list<string>
     */
    private array $subjects = [
        'Laptop will not boot after the latest update',
        'Cannot connect to the corporate VPN from home',
        'Invoice for last month shows the wrong company name',
        'Printer on the second floor keeps jamming',
        'Locked out of my account after too many attempts',
        'Requesting a second monitor for the design desk',
        'Duplicate charge on the annual subscription',
        'Payslip for November is missing overtime hours',
        'Wi-Fi drops every few minutes in the east meeting room',
        'Need access to the shared finance drive',
        'Outlook keeps asking for my password',
        'Refund request for a cancelled order',
        'New starter laptop and account setup',
        'Conference room projector has no signal',
        'AC is not working in the open plan area',
        'Replacement access badge needed',
        'Excel crashes when opening large exports',
        'Clarification on the leave carry-over policy',
        'Payment failed but the card was charged',
        'Shared mailbox is not receiving external mail',
        'Monitor flickers when connected through the dock',
        'Update billing address for our account',
        'Request to install design software',
        'Fire alarm test scheduled for next week',
    ];

    public function run(): void
    {
        if (Ticket::query()->exists()) {
            $this->command?->warn('Tickets already exist — skipping demo data.');

            return;
        }

        $roles = Role::query()->get()->keyBy('name');
        $departments = Department::query()->with('categories')->get()->keyBy('slug');

        if ($roles->isEmpty() || $departments->isEmpty()) {
            $this->command?->warn('Run RoleSeeder and DepartmentSeeder first.');

            return;
        }

        $admin = $this->makeUser('Amara Osei', 'admin@helpdesk.test', $roles[Role::ADMIN]->id, $departments['it-support']->id, 'IT Manager');

        $agents = collect([
            ['Nadia Rahman', 'agent@helpdesk.test', 'it-support', 'Support Team Lead'],
            ['Tom Alvarez', 'tom.alvarez@helpdesk.test', 'it-support', 'IT Support Specialist'],
            ['Priya Shah', 'priya.shah@helpdesk.test', 'billing', 'Billing Specialist'],
            ['Marcus Reed', 'marcus.reed@helpdesk.test', 'human-resources', 'HR Coordinator'],
            ['Elena Petrova', 'elena.petrova@helpdesk.test', 'facilities', 'Facilities Officer'],
        ])->map(fn (array $agent) => $this->makeUser(
            $agent[0],
            $agent[1],
            $roles[Role::AGENT]->id,
            $departments[$agent[2]]->id,
            $agent[3],
        ));

        $requesters = collect([
            ['Liam Carter', 'requester@helpdesk.test', 'it-support'],
            ['Sofia Nunes', 'sofia.nunes@example.test', 'billing'],
            ['Omar Haddad', 'omar.haddad@example.test', 'human-resources'],
            ['Grace Kim', 'grace.kim@example.test', 'it-support'],
            ['Daniel Meyer', 'daniel.meyer@example.test', 'facilities'],
            ['Aisha Bello', 'aisha.bello@example.test', 'billing'],
            ['Peter Novak', 'peter.novak@example.test', 'human-resources'],
            ['Yuki Tanaka', 'yuki.tanaka@example.test', 'it-support'],
            ['Carlos Mendes', 'carlos.mendes@example.test', 'facilities'],
            ['Hannah Wright', 'hannah.wright@example.test', 'billing'],
            ['Ibrahim Saleh', 'ibrahim.saleh@example.test', 'it-support'],
            ['Mia Laurent', 'mia.laurent@example.test', 'human-resources'],
            ['Noah Fischer', 'noah.fischer@example.test', 'facilities'],
            ['Zara Ali', 'zara.ali@example.test', 'it-support'],
        ])->map(fn (array $requester) => $this->makeUser(
            $requester[0],
            $requester[1],
            $roles[Role::REQUESTER]->id,
            $departments[$requester[2]]->id,
            null,
        ));

        $this->makeUser('Test User', 'test@example.com', $roles[Role::REQUESTER]->id, $departments['it-support']->id, null);

        for ($i = 0; $i < 60; $i++) {
            $this->createTicket($requesters, $agents, $admin, $departments);
        }
    }

    /**
     * @param  Collection<int, Department>  $departments
     * @param  Collection<int, User>  $agents
     * @param  Collection<int, User>  $requesters
     */
    private function createTicket(Collection $requesters, Collection $agents, User $admin, Collection $departments): void
    {
        $requester = $requesters->random();
        $department = $requester->department ?? $departments->random();
        $category = $department->categories->isNotEmpty()
            ? $department->categories->random()
            : Category::query()->inRandomOrder()->first();

        $status = fake()->randomElement([
            TicketStatus::Open,
            TicketStatus::Open,
            TicketStatus::InProgress,
            TicketStatus::InProgress,
            TicketStatus::InProgress,
            TicketStatus::Pending,
            TicketStatus::Resolved,
            TicketStatus::Resolved,
            TicketStatus::Closed,
        ]);

        $priority = fake()->randomElement([
            TicketPriority::Low,
            TicketPriority::Medium,
            TicketPriority::Medium,
            TicketPriority::Medium,
            TicketPriority::High,
            TicketPriority::High,
            TicketPriority::Urgent,
        ]);

        $createdAt = Carbon::now()->subDays(fake()->numberBetween(0, 60))->subMinutes(fake()->numberBetween(0, 1440));

        $agent = $status === TicketStatus::Open
            ? (fake()->boolean(25) ? $agents->random() : null)
            : $agents->random();

        $ticket = Ticket::query()->create([
            'subject' => fake()->randomElement($this->subjects),
            'description' => $this->description($requester),
            'user_id' => $requester->id,
            'assigned_to' => $agent?->id,
            'department_id' => $department->id,
            'category_id' => $category?->id,
            'status' => $status,
            'priority' => $priority,
            'due_at' => $priority->weight() >= 3 ? $createdAt->copy()->addDays(2) : null,
        ]);

        $this->stamp('tickets', $ticket->getKey(), $createdAt);

        $this->recordHistory($ticket, null, TicketStatus::Open, $requester, $createdAt->copy(), 'Ticket submitted.');

        $cursor = $createdAt->copy()->addMinutes(fake()->numberBetween(5, 90));

        if ($agent) {
            $assignment = TicketAssignment::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $agent->id,
                'assigned_by' => $admin->id,
                'note' => 'Routed to the '.$department->name.' queue.',
            ]);
            $this->stamp('ticket_assignments', $assignment->getKey(), $cursor);

            $this->notify($agent, $ticket, 'TicketAssigned', $cursor);
        }

        $transitions = match ($status) {
            TicketStatus::Open => [],
            TicketStatus::InProgress => [TicketStatus::InProgress],
            TicketStatus::Pending => [TicketStatus::InProgress, TicketStatus::Pending],
            TicketStatus::Resolved => [TicketStatus::InProgress, TicketStatus::Resolved],
            TicketStatus::Closed => [TicketStatus::InProgress, TicketStatus::Resolved, TicketStatus::Closed],
        };

        $previous = TicketStatus::Open;

        foreach ($transitions as $next) {
            $cursor = $cursor->copy()->addMinutes(fake()->numberBetween(30, 900));
            $this->recordHistory($ticket, $previous, $next, $agent ?? $admin, $cursor->copy());
            $previous = $next;
        }

        $replyCount = $status->isFinal() ? fake()->numberBetween(1, 4) : fake()->numberBetween(0, 3);
        $firstAgentReply = null;
        $lastReply = null;

        for ($r = 0; $r < $replyCount; $r++) {
            $author = $r % 2 === 0 ? $requester : ($agent ?? $agents->random());
            $cursor = $cursor->copy()->addMinutes(fake()->numberBetween(10, 600));

            $reply = TicketReply::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $author->id,
                'body' => $author->id === $requester->id
                    ? $this->requesterMessage()
                    : $this->agentMessage($agent ?? $author),
                'is_internal' => $author->id !== $requester->id && fake()->boolean(15),
            ]);

            $this->stamp('ticket_replies', $reply->getKey(), $cursor);

            $lastReply = $cursor;

            if ($author->id !== $requester->id && $firstAgentReply === null) {
                $firstAgentReply = $cursor;
            }

            if (fake()->boolean(15)) {
                $attachment = TicketAttachment::query()->create([
                    'ticket_id' => $ticket->id,
                    'ticket_reply_id' => $reply->id,
                    'uploaded_by' => $author->id,
                    'file_name' => Str::slug(fake()->words(2, true)).'.'.fake()->randomElement(['pdf', 'png', 'log']),
                    'file_path' => 'attachments/'.Str::uuid().'.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => fake()->numberBetween(20_000, 3_000_000),
                ]);

                $this->stamp('ticket_attachments', $attachment->getKey(), $cursor);
            }
        }

        if (fake()->boolean(20)) {
            $attachment = TicketAttachment::query()->create([
                'ticket_id' => $ticket->id,
                'uploaded_by' => $requester->id,
                'file_name' => Str::slug(fake()->words(3, true)).'.png',
                'file_path' => 'attachments/'.Str::uuid().'.png',
                'mime_type' => 'image/png',
                'file_size' => fake()->numberBetween(30_000, 2_500_000),
            ]);

            $this->stamp('ticket_attachments', $attachment->getKey(), $createdAt->copy()->addMinutes(10));
        }

        $resolvedAt = $status->isFinal() ? $cursor->copy()->addMinutes(15) : null;
        $closedAt = $status === TicketStatus::Closed ? $cursor->copy()->addDays(1) : null;

        $tagPool = Tag::query()->pluck('id');

        if ($tagPool->isNotEmpty() && fake()->boolean(70)) {
            $ticket->tags()->syncWithoutDetaching(
                $tagPool->random(fake()->numberBetween(1, min(2, $tagPool->count())))->all()
            );
        }

        $ticket->forceFill([
            'first_response_at' => $firstAgentReply,
            'last_reply_at' => $lastReply,
            'resolved_at' => $resolvedAt,
            'closed_at' => $closedAt,
        ])->saveQuietly();

        DB::table('tickets')->where('id', $ticket->id)->update([
            'updated_at' => $lastReply ?? $cursor,
        ]);

        // Give the demo data both SLA clocks and a state that matches them.
        $fresh = $ticket->fresh();

        if ($fresh !== null && $fresh->response_due_at === null) {
            $fresh->forceFill([
                'response_due_at' => $fresh->created_at->copy()->addHours(
                    TicketMeta::firstResponseHours($priority, $department->id)
                ),
            ])->saveQuietly();

            $fresh->forceFill(['sla_status' => SlaTracker::ticketState($fresh)])->saveQuietly();
        }

        if ($status->isFinal()) {
            $this->notify($requester, $ticket, 'TicketResolved', $resolvedAt ?? $cursor);
        }
    }

    private function makeUser(string $name, string $email, int $roleId, ?int $departmentId, ?string $jobTitle): User
    {
        return User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => 'password',
                'email_verified_at' => now(),
                'role_id' => $roleId,
                'department_id' => $departmentId,
                'job_title' => $jobTitle,
                'is_active' => true,
                'last_seen_at' => now()->subMinutes(fake()->numberBetween(1, 4000)),
            ],
        );
    }

    private function recordHistory(
        Ticket $ticket,
        ?TicketStatus $from,
        TicketStatus $to,
        ?User $user,
        Carbon $at,
        ?string $note = null,
    ): void {
        $history = TicketStatusHistory::query()->create([
            'ticket_id' => $ticket->id,
            'changed_by' => $user?->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);

        $this->stamp('ticket_status_histories', $history->getKey(), $at);
    }

    private function notify(User $user, Ticket $ticket, string $type, Carbon $at): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\'.$type,
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'ticket_id' => $ticket->id,
                'reference' => $ticket->reference,
                'subject' => $ticket->subject,
                'message' => $type === 'TicketAssigned'
                    ? 'You were assigned ticket '.$ticket->reference.'.'
                    : 'Ticket '.$ticket->reference.' has been resolved.',
            ]),
            'read_at' => fake()->boolean(40) ? $at : null,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    /**
     * Write timestamps straight to the row so history looks realistic.
     */
    private function stamp(string $table, int $id, Carbon $at): void
    {
        DB::table($table)->where('id', $id)->update([
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function description(User $requester): string
    {
        $opening = fake()->randomElement([
            'Hi team,',
            'Good morning,',
            'Hello support,',
            'Hi,',
        ]);

        return $opening."\n\n".fake()->paragraphs(2, true)."\n\nThanks,\n".$requester->name;
    }

    private function requesterMessage(): string
    {
        return fake()->randomElement([
            'Thanks for the quick reply — I have attached the screenshot from my side.',
            'Any update on this? It is blocking my work today.',
            'That fixed one of the errors but the second one is still appearing.',
            'I tried restarting as suggested, but the problem came back after ten minutes.',
            'Happy to jump on a quick call if that is easier.',
            'The issue happens every morning around 9am, in case that helps.',
        ]);
    }

    private function agentMessage(User $agent): string
    {
        return fake()->randomElement([
            'Thanks for reporting this. Could you confirm the exact error message you see?',
            'I have reproduced the issue on my side and escalated it to the platform team.',
            'A fix has been applied — please try again and let us know if it persists.',
            'I have reset the relevant permissions; you may need to sign out and back in.',
            'This is now scheduled with facilities for tomorrow morning.',
            'Internal note: related to the recurring ticket from last month, checking the root cause.',
        ])."\n\n".'— '.$agent->name;
    }
}
