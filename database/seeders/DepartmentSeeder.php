<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'IT Support',
                'slug' => 'it-support',
                'email' => 'it-support@helpdesk.test',
                'description' => 'Hardware, software, accounts and network issues.',
            ],
            [
                'name' => 'Billing',
                'slug' => 'billing',
                'email' => 'billing@helpdesk.test',
                'description' => 'Invoices, payments, refunds and subscription questions.',
            ],
            [
                'name' => 'Human Resources',
                'slug' => 'human-resources',
                'email' => 'hr@helpdesk.test',
                'description' => 'Payroll, leave, onboarding and employee records.',
            ],
            [
                'name' => 'Facilities',
                'slug' => 'facilities',
                'email' => 'facilities@helpdesk.test',
                'description' => 'Office maintenance, access badges, cleaning and security.',
            ],
        ];

        foreach ($departments as $department) {
            Department::query()->updateOrCreate(
                ['slug' => $department['slug']],
                $department + ['is_active' => true],
            );
        }
    }
}
