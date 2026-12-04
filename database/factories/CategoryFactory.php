<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement(['VPN', 'Email', 'Billing', 'Printer', 'Laptop', 'Payroll', 'Access', 'Network', 'Refunds', 'Onboarding'])
            .' '
            .fake()->randomElement(['Issue', 'Request', 'Failure', 'Setup']);

        return [
            'department_id' => Department::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(8),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
