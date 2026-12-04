<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketStatusHistory>
 */
class TicketStatusHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $from = fake()->randomElement(TicketStatus::cases());
        $to = fake()->randomElement(array_values(array_filter(
            TicketStatus::cases(),
            fn (TicketStatus $status) => $status !== $from,
        )));

        return [
            'ticket_id' => Ticket::factory(),
            'changed_by' => User::factory(),
            'from_status' => $from,
            'to_status' => $to,
            'note' => fake()->optional()->sentence(),
        ];
    }
}
