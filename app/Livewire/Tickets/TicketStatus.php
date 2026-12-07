<?php

namespace App\Livewire\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus as TicketStatusEnum;
use App\Models\Ticket;
use App\Support\TicketMeta;
use App\Support\TicketWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Status and priority controls for the ticket detail page.
 */
class TicketStatus extends Component
{
    use AuthorizesRequests;

    public Ticket $ticket;

    public string $status = '';

    public string $priority = '';

    public string $note = '';

    public ?string $feedback = null;

    public function mount(Ticket $ticket): void
    {
        $this->ticket = $ticket;
        $this->syncFromTicket();
    }

    #[On('ticket-updated')]
    public function syncFromTicket(): void
    {
        $this->ticket->refresh();
        $this->status = $this->ticket->status->value;
        $this->priority = $this->ticket->priority->value;
    }

    public function save(): void
    {
        $this->authorize('updateStatus', $this->ticket);
        $this->authorize('updatePriority', $this->ticket);

        $allowed = array_map(fn (TicketPriority $priority) => $priority->value, TicketMeta::activePriorities());

        $this->validate([
            'status' => ['required', Rule::enum(TicketStatusEnum::class)],
            'priority' => ['required', 'string', Rule::in($allowed)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $messages = [];

        if ($this->status !== $this->ticket->status->value) {
            $messages[] = TicketWorkflow::changeStatus(
                $this->ticket,
                TicketStatusEnum::from($this->status),
                $this->note !== '' ? $this->note : null,
                auth()->user(),
            );
        }

        if ($this->priority !== $this->ticket->priority->value) {
            $messages[] = TicketWorkflow::changePriority(
                $this->ticket,
                TicketPriority::from($this->priority),
                auth()->user(),
            );
        }

        $this->note = '';
        $this->feedback = $messages === [] ? __('No changes to save.') : implode(' ', $messages);

        $this->syncFromTicket();
        $this->dispatch('ticket-updated');
    }

    public function render(): View
    {
        return view('livewire.tickets.ticket-status', [
            'statuses' => TicketMeta::transitions($this->ticket->status),
            'priorities' => TicketMeta::activePriorities(),
        ]);
    }
}
