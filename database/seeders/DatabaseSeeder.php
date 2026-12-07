<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            DepartmentSeeder::class,
            CategorySeeder::class,
            PrioritySeeder::class,
            TicketStatusSeeder::class,
            SlaRuleSeeder::class,
            TagSeeder::class,
            HelpdeskSeeder::class,
        ]);
    }
}
