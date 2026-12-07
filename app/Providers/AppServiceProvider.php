<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Category;
use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\RolePolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerAuthorization();

        // Live counters for the shell, so the sidebar and bell never show stale zeros.
        View::composer('layouts.partials.sidebar', function ($view): void {
            $user = auth()->user();

            if ($user === null) {
                return;
            }

            $view->with('openTickets', Ticket::query()
                ->visibleTo($user)
                ->whereIn('status', \App\Enums\TicketStatus::activeValues())
                ->count());
        });

        View::composer('layouts.partials.topbar', function ($view): void {
            $user = auth()->user();

            if ($user === null) {
                return;
            }

            $view->with([
                'recentNotifications' => $user->notifications()->latest()->limit(6)->get(),
                'unreadNotifications' => $user->unreadNotifications()->count(),
            ]);
        });
    }

    /**
     * Permissions become gates, and model abilities go through policies.
     */
    private function registerAuthorization(): void
    {
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        foreach (Permission::cases() as $permission) {
            Gate::define(
                $permission->value,
                fn (User $user): bool => $user->hasPermission($permission),
            );
        }
    }
}
