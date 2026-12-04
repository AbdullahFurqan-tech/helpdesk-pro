<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Models\Department;
use App\Models\SlaRule;
use Illuminate\Database\Seeder;

class SlaRuleSeeder extends Seeder
{
    public function run(): void
    {
        $it = Department::query()->where('slug', 'it-support')->first();
        $billing = Department::query()->where('slug', 'billing')->first();

        $rules = [
            [
                'name' => 'Desk default',
                'priority' => null,
                'department_id' => null,
                'first_response_hours' => 8,
                'resolution_hours' => 72,
            ],
            [
                'name' => 'Urgent incidents',
                'priority' => TicketPriority::Urgent->value,
                'department_id' => null,
                'first_response_hours' => 1,
                'resolution_hours' => 8,
            ],
            [
                'name' => 'High priority',
                'priority' => TicketPriority::High->value,
                'department_id' => null,
                'first_response_hours' => 2,
                'resolution_hours' => 24,
            ],
            [
                'name' => 'IT support outages',
                'priority' => TicketPriority::Urgent->value,
                'department_id' => $it?->id,
                'first_response_hours' => 1,
                'resolution_hours' => 4,
            ],
            [
                'name' => 'Billing disputes',
                'priority' => null,
                'department_id' => $billing?->id,
                'first_response_hours' => 4,
                'resolution_hours' => 48,
            ],
        ];

        foreach ($rules as $rule) {
            SlaRule::query()->updateOrCreate(
                ['name' => $rule['name']],
                $rule + ['is_active' => true],
            );
        }
    }
}
