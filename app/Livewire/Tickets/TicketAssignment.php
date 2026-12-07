<?php

namespace App\Livewire\Tickets;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Agent assignment and department routing for the ticket detail page.
 */
class TicketAssignment extends Component
{
    use AuthorizesRequests;

    public Ticket $ticket;

    public string $assigned_to = '';

    public string $department_id = '';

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
        $this->assigned_to = (string) ($this->ticket->assigned_to ?? '');
        $this->department_id = (string) ($this->ticket->department_id ?? '');
    }

    public function save(): void
    {
        $this->authorize('assign', $this->ticket);
        $this->authorize('updateDepartment', $this->ticket);

        $this->validate([
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $messages = [];

        if ($this->assigned_to !== (string) ($this->ticket->assigned_to ?? '')) {
            $agent = $this->assigned_to !== ''
                ? User::query()->findOrFail($this->assigned_to)
                : null;

            $messages[] = TicketWorkflow::assign(
                $this->ticket,
                $agent,
                $this->note !== '' ? $this->note : null,
                auth()->user(),
            );
        }

        if ($this->department_id !== (string) ($this->ticket->department_id ?? '')) {
            $messages[] = TicketWorkflow::changeDepartment(
                $this->ticket,
                $this->department_id !== '' ? (int) $this->department_id : null,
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
        return view('livewire.tickets.ticket-assignment', [
            'canAssign' => auth()->user()->can('assign', $this->ticket),
            'agents' => User::query()
                ->where('is_active', true)
                ->whereHas('role', fn (Builder $query) => $query->whereIn('name', ['agent', 'admin']))
                ->orderBy('name')
                ->get(['id', 'name', 'role_id']),
            'departments' => Department::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }
}
