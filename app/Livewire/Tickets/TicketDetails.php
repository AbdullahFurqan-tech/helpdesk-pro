<?php

namespace App\Livewire\Tickets;

use App\Models\SlaRule;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Live ticket summary and facts.
 *
 * Rendered twice on the detail page: as the badge strip in the page header
 * ("header") and as the details card in the sidebar ("card"). Both refresh
 * whenever any sibling component reports a ticket change.
 */
class TicketDetails extends Component
{
    public Ticket $ticket;

    public bool $canViewRequester = false;

    public string $variant = 'card';

    public function mount(Ticket $ticket, bool $canViewRequester = false, string $variant = 'card'): void
    {
        $this->ticket = $ticket;
        $this->canViewRequester = $canViewRequester;
        $this->variant = $variant === 'header' ? 'header' : 'card';

        $this->loadRelations();
    }

    #[On('ticket-updated')]
    public function refreshTicket(): void
    {
        $this->ticket->refresh();
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->ticket->load(['requester', 'agent', 'department', 'category', 'tags']);
    }

    public function render(): View
    {
        return view('livewire.tickets.ticket-details', [
            'slaRule' => SlaRule::resolve($this->ticket->priority, $this->ticket->department_id),
        ]);
    }
}
