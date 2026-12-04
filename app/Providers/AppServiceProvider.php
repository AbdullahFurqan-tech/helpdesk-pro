<?php

namespace App\Providers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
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
        Gate::define('admin', fn ($user) => $user->isAdmin());
        Gate::define('manage-tickets', fn ($user) => $user->canManageTickets());
        Gate::define('view-customer-history', fn ($user) => $user->canManageTickets());

        // Live counters for the shell, so the sidebar and bell never show stale zeros.
        View::composer('layouts.partials.sidebar', function ($view): void {
            $user = auth()->user();

            if ($user === null) {
                return;
            }

            $canManage = $user->isAdmin() || $user->isAgent();

            $view->with('openTickets', Ticket::query()
                ->when(! $canManage, fn (Builder $query) => $query->where('user_id', $user->id))
                ->whereIn('status', TicketStatus::activeValues())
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
}
