<?php

namespace App\Livewire\Tickets;

use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\Ticket;
use App\Support\TicketMeta;
use App\Support\TicketWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * The interactive ticket form: validates, stores and redirects to the new ticket.
 */
class TicketCreate extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public string $subject = '';

    public string $description = '';

    public string $category_id = '';

    public string $priority = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $attachments = [];

    public function mount(): void
    {
        $this->authorize('create', Ticket::class);

        $priorities = TicketMeta::activePriorities();
        $medium = TicketPriority::Medium;

        $this->priority = in_array($medium, $priorities, true)
            ? $medium->value
            : ($priorities[0]->value ?? $medium->value);
    }

    public function save(): void
    {
        $this->authorize('create', Ticket::class);

        $allowed = array_map(fn (TicketPriority $priority) => $priority->value, TicketMeta::activePriorities());

        $validated = $this->validate([
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'priority' => ['required', 'string', Rule::in($allowed)],
            'attachments' => ['array', 'max:5'],
            'attachments.*' => [
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,pdf,txt,log,csv,doc,docx,xls,xlsx,zip',
            ],
        ]);

        $ticket = TicketWorkflow::create(auth()->user(), $validated, $this->attachments);

        session()->flash('success', __('Ticket :ref has been created.', ['ref' => $ticket->reference]));

        $this->redirectRoute('tickets.show', $ticket);
    }

    public function render(): View
    {
        return view('livewire.tickets.ticket-create', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->with('department:id,name')
                ->orderBy('name')
                ->get(),
            'priorities' => TicketMeta::activePriorities(),
        ]);
    }
}
