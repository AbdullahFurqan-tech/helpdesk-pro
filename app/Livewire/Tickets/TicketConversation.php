<?php

namespace App\Livewire\Tickets;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Support\TicketAttachments;
use App\Support\TicketWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The ticket conversation: the original request, public replies, internal
 * notes and their attachments.
 *
 * Requesters only ever receive the public replies; agents and administrators
 * get the whole thread, including notes flagged as internal.
 */
class TicketConversation extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public Ticket $ticket;

    public string $body = '';

    public bool $is_internal = false;

    /** @var array<int, TemporaryUploadedFile> */
    public array $attachments = [];

    public ?string $feedback = null;

    public function mount(Ticket $ticket): void
    {
        $this->ticket = $ticket;
    }

    #[On('ticket-updated')]
    public function refreshTicket(): void
    {
        $this->ticket->refresh();
    }

    /**
     * Reject a bad file as soon as it is picked, instead of at submit time.
     */
    public function updatedAttachments(): void
    {
        $this->resetValidation();

        try {
            $this->validate(TicketAttachments::rules());
        } catch (ValidationException $exception) {
            $this->attachments = [];

            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }
        }
    }

    public function save(): void
    {
        $this->authorize('reply', $this->ticket);

        if ($this->is_internal) {
            $this->authorize('addInternalNote', $this->ticket);
        }

        if ($this->ticket->isClosed()) {
            $this->addError('body', __('This ticket is closed. Reopen it to continue the conversation.'));

            return;
        }

        $validated = $this->validate(array_merge([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['boolean'],
        ], TicketAttachments::rules()));

        TicketWorkflow::reply(
            $this->ticket,
            auth()->user(),
            $validated['body'],
            (bool) $this->is_internal,
            $this->attachments,
        );

        $this->reset('body', 'attachments', 'is_internal');
        $this->feedback = __('Reply added.');

        $this->dispatch('ticket-updated');
    }

    public function deleteAttachment(int $attachmentId): void
    {
        $attachment = TicketAttachment::query()
            ->where('ticket_id', $this->ticket->getKey())
            ->findOrFail($attachmentId);

        $this->authorize('deleteAttachment', [$this->ticket, $attachment]);

        TicketAttachments::delete($attachment);

        $this->feedback = __('Attachment removed.');

        $this->dispatch('ticket-updated');
    }

    public function render(): View
    {
        $user = auth()->user();
        $canManage = $user->canManageTickets();

        // Attachments carry their reply so the policy check never queries per
        // file, and each author arrives with the role the staff badge needs.
        $this->ticket->load(['requester', 'attachments.reply']);

        $replies = $this->ticket->replies()
            ->with(['author.role.permissions', 'attachments.reply'])
            ->when(! $canManage, fn (Builder $query) => $query->public())
            ->oldest()
            ->get();

        return view('livewire.tickets.ticket-conversation', [
            'replies' => $replies,
            'canReply' => $user->can('reply', $this->ticket),
            'canInternal' => $user->can('addInternalNote', $this->ticket),
            'maxFiles' => TicketAttachments::maxFiles(),
            'maxMegabytes' => TicketAttachments::maxMegabytes(),
            'mimes' => TicketAttachments::mimes(),
        ]);
    }
}
