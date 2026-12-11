<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Support\TicketMeta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Only these four fields are accepted. The requester comes from the token, and
 * the department comes from the category, so a client cannot plant either.
 */
class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', Ticket::class);
    }

    public function rules(): array
    {
        $allowed = array_map(fn (TicketPriority $priority) => $priority->value, TicketMeta::activePriorities());

        return [
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'priority' => ['required', 'string', Rule::in($allowed)],
        ];
    }
}
