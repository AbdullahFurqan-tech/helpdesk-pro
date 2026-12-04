<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Models\Priority;
use Illuminate\Database\Seeder;

class PrioritySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'key' => TicketPriority::Low->value,
                'description' => 'Cosmetic or low impact. Handled when the desk is quiet.',
                'first_response_hours' => 24,
                'resolution_hours' => 120,
                'sort_order' => 1,
            ],
            [
                'key' => TicketPriority::Medium->value,
                'description' => 'Normal business impact with a reasonable workaround.',
                'first_response_hours' => 8,
                'resolution_hours' => 72,
                'sort_order' => 2,
            ],
            [
                'key' => TicketPriority::High->value,
                'description' => 'Blocks a person or team from working.',
                'first_response_hours' => 2,
                'resolution_hours' => 24,
                'sort_order' => 3,
            ],
            [
                'key' => TicketPriority::Urgent->value,
                'description' => 'Outage or business critical, drops everything else.',
                'first_response_hours' => 1,
                'resolution_hours' => 8,
                'sort_order' => 4,
            ],
        ];

        foreach ($rows as $row) {
            Priority::query()->updateOrCreate(['key' => $row['key']], $row + ['is_active' => true]);
        }
    }
}
