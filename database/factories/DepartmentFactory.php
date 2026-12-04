<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $base = fake()->randomElement([
            'IT Support',
            'Billing',
            'Human Resources',
            'Facilities',
            'Sales',
            'Legal',
            'Logistics',
        ]).' '.Str::upper(fake()->unique()->lexify('???'));

        // Keep the generated name/slug unique even when seeded rows exist.
        $name = $base;
        $slug = Str::slug($name);
        $suffix = 2;

        while (Department::query()->where('slug', $slug)->exists()) {
            $name = $base.' '.$suffix++;
            $slug = Str::slug($name);
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'email' => Str::slug($name).'@helpdesk.test',
            'description' => fake()->sentence(10),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
