<?php

namespace App\Livewire\Tickets;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Debounced search box for the ticket queue.
 */
class TicketSearch extends Component
{
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->dispatch('ticket-search-updated', search: $this->search);
    }

    #[On('ticket-filters-reset')]
    public function clear(): void
    {
        if ($this->search === '') {
            return;
        }

        $this->search = '';
        $this->dispatch('ticket-search-updated', search: '');
    }

    public function render(): View
    {
        return view('livewire.tickets.ticket-search');
    }
}
