<?php

namespace Database\Seeders;

use App\Enums\TicketStatus;
use App\Models\TicketStatusSetting;
use Illuminate\Database\Seeder;

class TicketStatusSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'key' => TicketStatus::Open->value,
                'description' => 'Submitted and waiting for an agent to pick it up.',
                'sort_order' => 1,
            ],
            [
                'key' => TicketStatus::InProgress->value,
                'description' => 'An agent is actively working on the request.',
                'sort_order' => 2,
            ],
            [
                'key' => TicketStatus::Pending->value,
                'description' => 'Waiting on the requester, a vendor or another team.',
                'sort_order' => 3,
            ],
            [
                'key' => TicketStatus::Resolved->value,
                'description' => 'The fix is in place; the requester can still reopen.',
                'sort_order' => 4,
            ],
            [
                'key' => TicketStatus::Closed->value,
                'description' => 'Signed off and archived. Reopen to continue the conversation.',
                'sort_order' => 5,
            ],
        ];

        foreach ($rows as $row) {
            TicketStatusSetting::query()->updateOrCreate(['key' => $row['key']], $row + ['is_active' => true]);
        }
    }
}
