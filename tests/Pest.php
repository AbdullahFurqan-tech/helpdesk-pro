<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketStatusSetting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PrioritySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TicketStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Pest configuration
|--------------------------------------------------------------------------
|
| The Phase 12 suite uses Pest syntax. The older suites are plain PHPUnit
| classes and stay untouched: Pest runs them too, so `php artisan test`
| covers everything.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature/Phase12');

/**
 * Seed the roles, permissions, priorities and statuses the desk needs.
 */
function seedDesk(): void
{
    foreach ([RoleSeeder::class, PermissionSeeder::class, PrioritySeeder::class, TicketStatusSeeder::class] as $seeder) {
        app($seeder)->run();
    }
}

/**
 * A department with one active category, ready to receive tickets.
 */
function deskCategory(?Department $department = null): Category
{
    $department ??= Department::factory()->create();

    return Category::factory()->create(['department_id' => $department->id]);
}

/**
 * An open ticket in the given category, owned by the given requester.
 *
 * @param  array<string, mixed>  $overrides
 */
function deskTicket(User $requester, Category $category, array $overrides = []): Ticket
{
    return Ticket::factory()->open()->create($overrides + [
        'user_id' => $requester->id,
        'department_id' => $category->department_id,
        'category_id' => $category->id,
        'priority' => TicketPriority::Medium,
    ]);
}

/**
 * An active, verified user in the named role.
 */
function deskUser(string $role, array $attributes = []): User
{
    $factory = match ($role) {
        Role::ADMIN => User::factory()->admin(),
        Role::AGENT => User::factory()->agent(),
        default => User::factory()->requester(),
    };

    return $factory->create($attributes + [
        'email_verified_at' => now(),
        'is_active' => true,
    ]);
}

/**
 * The ticket statuses and priorities resolved from the seeded settings.
 */
function deskStatus(TicketStatus $status): string
{
    return TicketStatusSetting::query()->where('key', $status->value)->value('key') ?? $status->value;
}

/**
 * The configured first-response hours for a priority.
 */
function deskFirstResponseHours(string $priority): int
{
    return (int) Priority::query()->where('key', $priority)->value('first_response_hours');
}
