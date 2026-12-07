<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\SlaRule;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\TicketMeta;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Ticket::class);

        $user = $request->user();
        $canManage = $user->canManageTickets();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'department' => ['nullable', 'integer'],
            'assignee' => ['nullable', 'string', 'max:20'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'priority', 'updated'])],
        ]);

        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        $tickets = Ticket::query()
            ->with(['requester', 'agent', 'department', 'category', 'tags'])
            ->visibleTo($user)
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('reference', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn (Builder $query, string $priority) => $query->where('priority', $priority))
            ->when($filters['department'] ?? null, fn (Builder $query, int $id) => $query->where('department_id', $id))
            ->when($filters['assignee'] ?? null, function (Builder $query, string $assignee) use ($user): void {
                match ($assignee) {
                    'me' => $query->where('assigned_to', $user->id),
                    'unassigned' => $query->whereNull('assigned_to'),
                    default => null,
                };
            })
            ->when(
                ($filters['sort'] ?? 'newest') === 'oldest',
                fn (Builder $query) => $query->orderBy('created_at'),
                fn (Builder $query) => $query->when(
                    ($filters['sort'] ?? 'newest') === 'priority',
                    fn (Builder $query) => $query->orderByRaw(
                        "case priority when 'urgent' then 4 when 'high' then 3 when 'medium' then 2 else 1 end desc"
                    )->latest(),
                    fn (Builder $query) => $query->latest('updated_at'),
                ),
            )
            ->paginate(12)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'canManage' => $canManage,
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Ticket::class);

        return view('tickets.create', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->with('department:id,name')
                ->orderBy('name')
                ->get(),
            'priorities' => TicketMeta::activePriorities(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Ticket::class);

        $user = $request->user();
        $allowed = array_map(fn (TicketPriority $priority) => $priority->value, TicketMeta::activePriorities());

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'priority' => ['required', 'string', Rule::in($allowed)],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,pdf,txt,log,csv,doc,docx,xls,xlsx,zip',
            ],
        ]);

        $category = Category::query()->findOrFail($validated['category_id']);
        $priority = TicketPriority::from($validated['priority']);
        $departmentId = $category->department_id ?? $user->department_id;

        $ticket = DB::transaction(function () use ($validated, $priority, $category, $departmentId, $user, $request): Ticket {
            $ticket = Ticket::query()->create([
                'subject' => $validated['subject'],
                'description' => $validated['description'],
                'user_id' => $user->id,
                'department_id' => $departmentId,
                'category_id' => $category->id,
                'status' => TicketStatus::Open,
                'priority' => $priority,
                'due_at' => now()->addHours(TicketMeta::resolutionHours($priority, $departmentId)),
            ]);

            TicketStatusHistory::query()->create([
                'ticket_id' => $ticket->id,
                'changed_by' => $user->id,
                'from_status' => null,
                'to_status' => TicketStatus::Open,
                'note' => __('Ticket submitted.'),
            ]);

            $this->storeAttachments($ticket, $request->file('attachments') ?? [], $user, null);

            return $ticket;
        });

        AuditLogger::record('ticket.created', $ticket, __(':name opened ticket :ref.', [
            'name' => $user->name,
            'ref' => $ticket->reference,
        ]), ['priority' => $priority->value, 'department_id' => $departmentId]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', __('Ticket :ref has been created.', ['ref' => $ticket->reference]));
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $user = $request->user();

        $this->authorize('view', $ticket);

        $canManage = $user->can('updateStatus', $ticket);
        $canAssign = $user->can('assign', $ticket);
        $canInternal = $user->can('addInternalNote', $ticket);
        $canViewRequester = $ticket->requester !== null && $user->can('view', $ticket->requester);

        $ticket->load([
            'requester',
            'agent',
            'department',
            'category',
            'tags',
            'attachments.uploader',
            'statusHistories.user',
            'assignments.user',
            'assignments.assignedBy',
        ]);

        $replies = $ticket->replies()
            ->with(['author', 'attachments'])
            ->when(! $canManage, fn (Builder $query) => $query->public())
            ->oldest()
            ->get();

        return view('tickets.show', [
            'ticket' => $ticket,
            'replies' => $replies,
            'canManage' => $canManage,
            'canAssign' => $canAssign,
            'canInternal' => $canInternal,
            'canViewRequester' => $canViewRequester,
            'statuses' => TicketMeta::transitions($ticket->status),
            'priorities' => TicketMeta::activePriorities(),
            'departments' => $canAssign
                ? Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'agents' => $canAssign
                ? User::query()
                    ->where('is_active', true)
                    ->whereHas('role', fn (Builder $query) => $query->whereIn('name', ['agent', 'admin']))
                    ->orderBy('name')
                    ->get(['id', 'name', 'role_id'])
                : collect(),
            'slaRule' => SlaRule::resolve($ticket->priority, $ticket->department_id),
            'requesterStats' => [
                'opened' => Ticket::where('user_id', $ticket->user_id)->count(),
                'open' => Ticket::where('user_id', $ticket->user_id)->active()->count(),
                'resolved' => Ticket::where('user_id', $ticket->user_id)
                    ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
                    ->count(),
            ],
            'agentStats' => $ticket->agent === null ? null : [
                'active' => $ticket->agent->assignedTickets()->active()->count(),
                'resolved' => $ticket->agent->assignedTickets()
                    ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
                    ->count(),
            ],
        ]);
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('updateStatus', $ticket);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $next = TicketStatus::from($validated['status']);
        $previous = $ticket->status;

        if ($next === $previous) {
            return back()->with('success', __('Status is already :status.', ['status' => $next->label()]));
        }

        $ticket->forceFill([
            'status' => $next,
            'resolved_at' => $next === TicketStatus::Resolved ? now() : ($next->isFinal() ? $ticket->resolved_at : null),
            'closed_at' => $next === TicketStatus::Closed ? now() : null,
        ])->save();

        $this->history($ticket, $previous, $next, $request->user(), $validated['note'] ?? null);

        AuditLogger::record('ticket.status', $ticket, __(':name moved :ref to :status.', [
            'name' => $request->user()->name,
            'ref' => $ticket->reference,
            'status' => $next->label(),
        ]), ['from' => $previous->value, 'to' => $next->value]);

        return back()->with('success', __('Status updated to :status.', ['status' => $next->label()]));
    }

    public function updateDepartment(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('updateDepartment', $ticket);

        $validated = $request->validate([
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
        ]);

        $departmentId = $validated['department_id'] ?? null;

        if ($ticket->department_id === $departmentId) {
            return back()->with('success', __('Ticket is already routed to that department.'));
        }

        $previous = $ticket->department?->name;

        $ticket->forceFill([
            'department_id' => $departmentId,
            'due_at' => $ticket->isFinal()
                ? $ticket->due_at
                : now()->addHours(TicketMeta::resolutionHours($ticket->priority, $departmentId)),
        ])->save();

        $ticket->load('department');

        AuditLogger::record('ticket.department', $ticket, __(':name routed :ref to :department.', [
            'name' => $request->user()->name,
            'ref' => $ticket->reference,
            'department' => $ticket->department?->name ?? __('no department'),
        ]), ['from' => $previous, 'to' => $ticket->department?->name]);

        return back()->with('success', __('Ticket routed to :department.', [
            'department' => $ticket->department?->name ?? __('no department'),
        ]));
    }

    public function updatePriority(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('updatePriority', $ticket);

        $allowed = array_map(fn (TicketPriority $priority) => $priority->value, TicketMeta::activePriorities());

        $validated = $request->validate([
            'priority' => ['required', 'string', Rule::in($allowed)],
        ]);

        $next = TicketPriority::from($validated['priority']);

        if ($next === $ticket->priority) {
            return back()->with('success', __('Priority is already :priority.', ['priority' => $next->label()]));
        }

        $previous = $ticket->priority;

        $ticket->forceFill([
            'priority' => $next,
            'due_at' => $ticket->isFinal()
                ? $ticket->due_at
                : now()->addHours(TicketMeta::resolutionHours($next, $ticket->department_id)),
        ])->save();

        AuditLogger::record('ticket.priority', $ticket, __(':name changed :ref priority from :from to :to.', [
            'name' => $request->user()->name,
            'ref' => $ticket->reference,
            'from' => $previous->label(),
            'to' => $next->label(),
        ]), ['from' => $previous->value, 'to' => $next->value]);

        return back()->with('success', __('Priority updated to :priority.', ['priority' => $next->label()]));
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $agent = isset($validated['assigned_to'])
            ? User::query()->findOrFail($validated['assigned_to'])
            : null;

        $ticket->forceFill(['assigned_to' => $agent?->id])->save();

        TicketAssignment::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent?->id,
            'assigned_by' => $request->user()->id,
            'note' => $validated['note'] ?? null,
        ]);

        AuditLogger::record('ticket.assigned', $ticket, $agent
            ? __(':name assigned :ref to :agent.', ['name' => $request->user()->name, 'ref' => $ticket->reference, 'agent' => $agent->name])
            : __(':name unassigned :ref.', ['name' => $request->user()->name, 'ref' => $ticket->reference]));

        return back()->with('success', $agent
            ? __('Ticket assigned to :agent.', ['agent' => $agent->name])
            : __('Ticket is now unassigned.'));
    }

    public function updateTags(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('updateTags', $ticket);

        $validated = $request->validate([
            'tags' => ['nullable', 'string', 'max:255'],
        ]);

        $names = collect(explode(',', (string) ($validated['tags'] ?? '')))
            ->map(fn (string $name) => trim($name))
            ->filter()
            ->unique(fn (string $name) => mb_strtolower($name))
            ->take(10);

        $ids = $names->map(fn (string $name) => Tag::query()->firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'color' => 'slate'],
        )->id);

        $ticket->tags()->sync($ids->all());

        AuditLogger::record('ticket.tags', $ticket, __(':name updated tags on :ref.', [
            'name' => $request->user()->name,
            'ref' => $ticket->reference,
        ]), ['tags' => $names->values()->all()]);

        return back()->with('success', __('Tags updated.'));
    }

    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('close', $ticket);

        if ($ticket->isClosed()) {
            return back()->with('success', __('This ticket is already closed.'));
        }

        $previous = $ticket->status;

        $ticket->forceFill([
            'status' => TicketStatus::Closed,
            'resolved_at' => $ticket->resolved_at ?? now(),
            'closed_at' => now(),
        ])->save();

        $this->history($ticket, $previous, TicketStatus::Closed, $request->user(), __('Closed by the requester.'));

        AuditLogger::record('ticket.closed', $ticket, __(':name closed :ref.', [
            'name' => $request->user()->name,
            'ref' => $ticket->reference,
        ]));

        return back()->with('success', __('Ticket closed. You can reopen it if the issue returns.'));
    }

    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('reopen', $ticket);

        if (! $ticket->isFinal()) {
            return back()->with('success', __('This ticket is already open.'));
        }

        $previous = $ticket->status;

        $ticket->forceFill([
            'status' => TicketStatus::Open,
            'resolved_at' => null,
            'closed_at' => null,
        ])->save();

        $this->history($ticket, $previous, TicketStatus::Open, $request->user(), __('Reopened.'));

        AuditLogger::record('ticket.reopened', $ticket, __(':name reopened :ref.', [
            'name' => $request->user()->name,
            'ref' => $ticket->reference,
        ]));

        return back()->with('success', __('Ticket reopened.'));
    }

    public function downloadAttachment(Request $request, Ticket $ticket, TicketAttachment $attachment): StreamedResponse
    {
        abort_unless($attachment->ticket_id === $ticket->id, 404);

        $this->authorize('downloadAttachment', $ticket);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($attachment->file_path), 404);

        return $disk->download($attachment->file_path, $attachment->file_name);
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeAttachments(Ticket $ticket, array $files, User $user, ?int $replyId): void
    {
        foreach ($files as $file) {
            $path = $file->store('attachments/'.$ticket->id, 'public');

            TicketAttachment::query()->create([
                'ticket_id' => $ticket->id,
                'ticket_reply_id' => $replyId,
                'uploaded_by' => $user->id,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }
    }

    private function history(Ticket $ticket, ?TicketStatus $from, TicketStatus $to, User $user, ?string $note): void
    {
        TicketStatusHistory::query()->create([
            'ticket_id' => $ticket->id,
            'changed_by' => $user->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }
}
