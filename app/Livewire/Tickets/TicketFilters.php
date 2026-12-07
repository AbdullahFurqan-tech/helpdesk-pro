<?php

namespace App\Livewire\Tickets;

use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Department;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Status, priority, department, assignee and sort selects.
 *
 * Every change is pushed to TicketList as a single filters event.
 */
class TicketFilters extends Component
{
    public string $status = '';

    public string $priority = '';

    public string $department = '';

    public string $assignee = '';

    public string $sla = '';

    public string $sort = 'newest';

    /**
     * @param  string  $property  The property Livewire just updated.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'priority', 'department', 'assignee', 'sla', 'sort'], true)) {
            $this->dispatchFilters();
        }
    }

    public function resetFilters(): void
    {
        $this->status = '';
        $this->priority = '';
        $this->department = '';
        $this->assignee = '';
        $this->sla = '';
        $this->sort = 'newest';

        // Ask the sibling search input to clear itself too.
        $this->dispatch('ticket-filters-reset');

        $this->dispatchFilters();
    }

    public function dispatchFilters(): void
    {
        $this->dispatch(
            'ticket-filters-updated',
            status: $this->status,
            priority: $this->priority,
            department: $this->department,
            assignee: $this->assignee,
            sla: $this->sla,
            sort: $this->sort,
        );
    }

    public function render(): View
    {
        return view('livewire.tickets.ticket-filters', [
            'departments' => Department::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'slaStates' => SlaStatus::cases(),
        ]);
    }
}
