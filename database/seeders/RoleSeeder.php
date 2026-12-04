<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => Role::ADMIN,
                'label' => 'Administrator',
                'description' => 'Full access: manages users, departments, categories and every ticket.',
            ],
            [
                'name' => Role::AGENT,
                'label' => 'Support Agent',
                'description' => 'Handles, replies to and resolves tickets assigned to them.',
            ],
            [
                'name' => Role::REQUESTER,
                'label' => 'Requester',
                'description' => 'Opens tickets and follows their progress.',
            ],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
