<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= 'password',
            'remember_token' => Str::random(10),
            'job_title' => fake()->jobTitle(),
            'is_active' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role_id' => $this->roleId(Role::ADMIN)]);
    }

    public function agent(): static
    {
        return $this->state(fn () => [
            'role_id' => $this->roleId(Role::AGENT),
            'department_id' => Department::query()->value('id') ?? Department::factory(),
        ]);
    }

    public function requester(): static
    {
        return $this->state(fn () => [
            'role_id' => $this->roleId(Role::REQUESTER),
            'department_id' => Department::factory(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Resolve (or create) the role with the given name, seeding its defaults.
     */
    protected function roleId(string $name): int
    {
        $role = Role::query()->firstOrCreate(
            ['name' => $name],
            ['label' => Str::headline($name)],
        );

        if (! $role->permissions()->exists()) {
            $role->syncDefaultPermissions();
        }

        return $role->id;
    }
}
