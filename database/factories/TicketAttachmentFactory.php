<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TicketAttachment>
 */
class TicketAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $extension = fake()->randomElement(['pdf', 'png', 'jpg', 'log', 'txt']);

        return [
            'ticket_id' => Ticket::factory(),
            'ticket_reply_id' => null,
            'uploaded_by' => User::factory(),
            'file_name' => Str::slug(fake()->words(3, true)).'.'.$extension,
            'file_path' => 'attachments/'.Str::uuid().'.'.$extension,
            'mime_type' => $extension === 'pdf' ? 'application/pdf' : 'image/'.$extension,
            'file_size' => fake()->numberBetween(12_000, 4_000_000),
        ];
    }
}
