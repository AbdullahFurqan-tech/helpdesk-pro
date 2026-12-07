<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TicketPriority;
use App\Support\TicketMeta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', $this->route('ticket', false) ?? app(\App\Models\Ticket::class));
    }

    public function rules(): array
    {
        $allowed = array_map(fn (TicketPriority $priority) => $priority->value, TicketMeta::activePriorities());

        return [
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'priority' => ['required', 'string', Rule::in($allowed)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'department_id' => $this->integer('department_id') ?: null,
        ]);
    }
}
