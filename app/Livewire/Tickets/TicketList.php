<?php

namespace App\Livewire\Tickets;

use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The ticket queue: search, filters, sorting and pagination.
 *
 * The inputs live in the TicketSearch and TicketFilters child components and
 * report their state through events, so only the list is re-rendered.
 */
class TicketList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $priority = '';

    public string $department = '';

    public string $assignee = '';

    public string $sla = '';

    public string $sort = 'newest';

    #[On('ticket-search-updated')]
    public function applySearch(string $search): void
    {
        $this->search = trim($search);
        $this->resetPage();
    }

    #[On('ticket-filters-updated')]
    public function applyFilters(
        string $status = '',
        string $priority = '',
        string $department = '',
        string $assignee = '',
        string $sla = '',
        string $sort = 'newest',
    ): void {
        $this->status = TicketStatus::tryFrom($status) === null ? '' : $status;
        $this->priority = TicketPriority::tryFrom($priority) === null ? '' : $priority;
        $this->department = ctype_digit($department) ? $department : '';
        $this->assignee = in_array($assignee, ['me', 'unassigned'], true) ? $assignee : '';
        $this->sla = SlaStatus::tryFrom($sla) === null ? '' : $sla;
        $this->sort = in_array($sort, ['newest', 'updated', 'oldest', 'priority'], true) ? $sort : 'newest';

        $this->resetPage();
    }

    #[On('ticket-filters-reset')]
    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->priority = '';
        $this->department = '';
        $this->assignee = '';
        $this->sla = '';
        $this->sort = 'newest';

        $this->resetPage();
    }

    public function hasFilters(): bool
    {
        return $this->search !== ''
            || $this->status !== ''
            || $this->priority !== ''
            || $this->department !== ''
            || $this->assignee !== ''
            || $this->sla !== '';
    }

    public function render(): View
    {
        $user = auth()->user();

        $tickets = Ticket::query()
            ->with(['requester', 'agent', 'department', 'category', 'tags'])
            ->visibleTo($user)
            ->when($this->search !== '', function (Builder $query): void {
                $term = $this->search;

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('reference', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->priority !== '', fn (Builder $query) => $query->where('priority', $this->priority))
            ->when($this->department !== '', fn (Builder $query) => $query->where('department_id', (int) $this->department))
            ->when($this->assignee === 'me', fn (Builder $query) => $query->where('assigned_to', $user->id))
            ->when($this->assignee === 'unassigned', fn (Builder $query) => $query->whereNull('assigned_to'))
            ->when($this->sla !== '', fn (Builder $query) => $query->where('sla_status', $this->sla))
            ->when(
                $this->sort === 'oldest',
                fn (Builder $query) => $query->orderBy('created_at'),
                fn (Builder $query) => $this->sort === 'priority'
                    ? $query->orderByRaw(
                        "case priority when 'urgent' then 4 when 'high' then 3 when 'medium' then 2 else 1 end desc"
                    )->latest()
                    : ($this->sort === 'updated' ? $query->latest('updated_at') : $query->latest()),
            )
            ->paginate(12);

        return view('livewire.tickets.ticket-list', [
            'tickets' => $tickets,
            'hasFilters' => $this->hasFilters(),
            'canManage' => $user->canManageTickets(),
        ]);
    }
}
