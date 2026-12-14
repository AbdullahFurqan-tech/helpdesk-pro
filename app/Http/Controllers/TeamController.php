<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $roleName = $request->string('role')->toString();

        $members = User::query()
            ->with(['role', 'department'])
            ->withCount([
                'assignedTickets as active_count' => fn (Builder $query) => $query
                    ->whereIn('status', TicketStatus::activeValues()),
                'assignedTickets as resolved_count' => fn (Builder $query) => $query
                    ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value]),
                'tickets as requested_count',
            ])
            ->when($roleName, fn (Builder $query) => $query
                ->whereHas('role', fn (Builder $role) => $role->where('name', $roleName)))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // The role list carries its own member counts, so the two totals below
        // cost nothing extra.
        $roles = Role::query()->withCount('users')->orderBy('id')->get();

        return view('team.index', [
            'members' => $members,
            'roles' => $roles,
            'roleName' => $roleName,
            'totalAgents' => (int) ($roles->firstWhere('name', Role::AGENT)?->users_count ?? 0),
            'totalRequesters' => (int) ($roles->firstWhere('name', Role::REQUESTER)?->users_count ?? 0),
        ]);
    }
}
