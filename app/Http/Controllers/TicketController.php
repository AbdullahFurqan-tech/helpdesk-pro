<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Events\TicketStatusChanged;
use App\Models\SlaRule;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\TicketAttachments;
use App\Support\TicketMeta;
use App\Support\TicketWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Ticket::class);

        // The listing itself is a Livewire component; the page is only a shell.
        return view('tickets.index');
    }

    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        return view('tickets.create');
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

        $ticket = TicketWorkflow::create($user, $validated, $request->file('attachments') ?? []);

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
        $canViewRequester = $ticket->requester !== null && $user->can('view', $ticket->requester);

        $ticket->load([
            'requester',
            'agent',
            'department',
            'category',
            'tags',
            'statusHistories.user',
            'assignments.user',
            'assignments.assignedBy',
        ]);

        // The conversation (replies, internal notes and attachments) is its own
        // Livewire component, so the page only loads what the panels beside it need.
        // One grouped read per person instead of one count per figure.
        $requesterCounts = Ticket::query()
            ->where('user_id', $ticket->user_id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $agentCounts = $ticket->agent === null ? collect() : Ticket::query()
            ->where('assigned_to', $ticket->agent->getKey())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $settled = [TicketStatus::Resolved->value, TicketStatus::Closed->value];

        return view('tickets.show', [
            'ticket' => $ticket,
            'canManage' => $canManage,
            'canAssign' => $canAssign,
            'canViewRequester' => $canViewRequester,
            'slaRule' => SlaRule::resolve($ticket->priority, $ticket->department_id),
            'requesterStats' => [
                'opened' => (int) $requesterCounts->sum(),
                'open' => (int) $requesterCounts->only(TicketStatus::activeValues())->sum(),
                'resolved' => (int) $requesterCounts->only($settled)->sum(),
            ],
            'agentStats' => $ticket->agent === null ? null : [
                'active' => (int) $agentCounts->only(TicketStatus::activeValues())->sum(),
                'resolved' => (int) $agentCounts->only($settled)->sum(),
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

        $message = TicketWorkflow::changeStatus(
            $ticket,
            TicketStatus::from($validated['status']),
            $validated['note'] ?? null,
            $request->user(),
        );

        return back()->with('success', $message);
    }

    public function updateDepartment(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('updateDepartment', $ticket);

        $validated = $request->validate([
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
        ]);

        $message = TicketWorkflow::changeDepartment(
            $ticket,
            $validated['department_id'] ?? null,
            $request->user(),
        );

        return back()->with('success', $message);
    }

    public function updatePriority(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('updatePriority', $ticket);

        $allowed = array_map(fn (TicketPriority $priority) => $priority->value, TicketMeta::activePriorities());

        $validated = $request->validate([
            'priority' => ['required', 'string', Rule::in($allowed)],
        ]);

        $message = TicketWorkflow::changePriority(
            $ticket,
            TicketPriority::from($validated['priority']),
            $request->user(),
        );

        return back()->with('success', $message);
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

        $message = TicketWorkflow::assign($ticket, $agent, $validated['note'] ?? null, $request->user());

        return back()->with('success', $message);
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

        TicketStatusChanged::dispatch($ticket, $previous, TicketStatus::Closed, $request->user());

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

        TicketStatusChanged::dispatch($ticket, $previous, TicketStatus::Open, $request->user());

        return back()->with('success', __('Ticket reopened.'));
    }

    public function downloadAttachment(Request $request, Ticket $ticket, TicketAttachment $attachment): StreamedResponse
    {
        // The attachment must belong to the ticket in the URL, and the policy
        // also hides files attached to internal notes from the requester.
        abort_unless((int) $attachment->ticket_id === (int) $ticket->getKey(), 404);

        $this->authorize('viewAttachment', [$ticket, $attachment]);

        return TicketAttachments::download($attachment);
    }

    private function history(Ticket $ticket, ?TicketStatus $from, TicketStatus $to, User $user, ?string $note): void
    {
        $ticket->statusHistories()->create([
            'changed_by' => $user->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }
}
