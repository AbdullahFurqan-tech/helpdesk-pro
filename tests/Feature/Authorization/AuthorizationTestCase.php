<?php

namespace Tests\Feature\Authorization;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PrioritySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TicketStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AuthorizationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(PrioritySeeder::class);
        $this->seed(TicketStatusSeeder::class);
    }

    protected function userWithRole(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->where('name', $role)->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function ticketFor(User $requester, array $attributes = []): Ticket
    {
        return Ticket::query()->create($attributes + [
            'subject' => 'Printer jam',
            'description' => 'The printer is jammed again.',
            'user_id' => $requester->getKey(),
            'status' => TicketStatus::Open,
            'priority' => TicketPriority::Medium,
        ]);
    }
}
