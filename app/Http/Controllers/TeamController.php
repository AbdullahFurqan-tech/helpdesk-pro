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

        return view('team.index', [
            'members' => $members,
            'roles' => Role::query()->orderBy('id')->get(),
            'roleName' => $roleName,
            'totalAgents' => User::whereHas('role', fn (Builder $query) => $query->where('name', Role::AGENT))->count(),
            'totalRequesters' => User::whereHas('role', fn (Builder $query) => $query->where('name', Role::REQUESTER))->count(),
        ]);
    }
}
