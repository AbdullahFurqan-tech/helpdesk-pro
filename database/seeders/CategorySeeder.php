<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'it-support' => [
                'Hardware' => 'Laptops, monitors, printers and peripherals.',
                'Software' => 'Installs, licences and application errors.',
                'Network' => 'Connectivity, VPN and Wi-Fi problems.',
                'Accounts & Access' => 'Passwords, permissions and account lockouts.',
            ],
            'billing' => [
                'Invoices' => 'Invoice copies, corrections and billing details.',
                'Refunds' => 'Refund requests and credit notes.',
                'Payment Issues' => 'Failed charges, duplicates and payment methods.',
            ],
            'human-resources' => [
                'Payroll' => 'Salary, overtime and payslip questions.',
                'Leave Requests' => 'Annual leave, sick leave and approvals.',
                'Onboarding' => 'New hire setup and paperwork.',
            ],
            'facilities' => [
                'Office Maintenance' => 'Repairs, lighting and furniture.',
                'Cleaning' => 'Cleaning schedules and supplies.',
                'Security & Access' => 'Badges, keys and building access.',
            ],
        ];

        foreach ($categories as $departmentSlug => $items) {
            $department = Department::query()->where('slug', $departmentSlug)->first();

            if (! $department) {
                continue;
            }

            foreach ($items as $name => $description) {
                Category::query()->updateOrCreate(
                    [
                        'department_id' => $department->id,
                        'slug' => Str::slug($name),
                    ],
                    [
                        'name' => $name,
                        'description' => $description,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
