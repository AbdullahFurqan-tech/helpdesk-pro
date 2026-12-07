<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'admin', 'agent', 'requester', 'supervisor', 'auditor', 'manager',
        ]);

        return [
            'name' => $name,
            'label' => Str::headline($name),
            'description' => fake()->sentence(),
        ];
    }

    /**
     * Give freshly created roles the permissions they ship with.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Role $role): void {
            $role->syncDefaultPermissions();
        });
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'name' => Role::ADMIN,
            'label' => 'Administrator',
            'description' => 'Full access to every ticket, report and setting.',
        ]);
    }

    public function agent(): static
    {
        return $this->state(fn () => [
            'name' => Role::AGENT,
            'label' => 'Support Agent',
            'description' => 'Handles and replies to assigned tickets.',
        ]);
    }

    public function requester(): static
    {
        return $this->state(fn () => [
            'name' => Role::REQUESTER,
            'label' => 'Requester',
            'description' => 'Opens tickets and follows their progress.',
        ]);
    }
}
