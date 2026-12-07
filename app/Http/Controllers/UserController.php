<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'integer'],
            'state' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        $users = User::query()
            ->with(['role', 'department'])
            ->withCount(['tickets', 'assignedTickets'])
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('job_title', 'like', "%{$term}%");
                });
            })
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query
                ->whereHas('role', fn (Builder $query) => $query->where('name', $role)))
            ->when($filters['department'] ?? null, fn (Builder $query, int $id) => $query->where('department_id', $id))
            ->when(($filters['state'] ?? null) === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when(($filters['state'] ?? null) === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Role::query()->orderBy('name')->get(),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'counts' => [
                'all' => User::query()->count(),
                'admins' => User::query()->whereHas('role', fn (Builder $q) => $q->where('name', Role::ADMIN))->count(),
                'agents' => User::query()->whereHas('role', fn (Builder $q) => $q->where('name', Role::AGENT))->count(),
                'requesters' => User::query()->whereHas('role', fn (Builder $q) => $q->where('name', Role::REQUESTER))->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'roles' => Role::query()->orderBy('name')->get(),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $this->validateUser($request);

        $user = User::query()->create($validated + [
            'email_verified_at' => now(),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        AuditLogger::record('user.created', $user, __(':admin created the :role account for :name.', [
            'admin' => $request->user()->name,
            'role' => $user->role?->label ?? 'user',
            'name' => $user->name,
        ]));

        return redirect()
            ->route('users.index')
            ->with('success', __(':name has been added to the team.', ['name' => $user->name]));
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load(['role', 'department']);

        $tickets = $user->tickets()
            ->with(['agent', 'category', 'department'])
            ->latest()
            ->limit(10)
            ->get();

        $resolved = $user->tickets()
            ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
            ->count();

        $responded = $user->tickets()->whereNotNull('first_response_at')->get(['created_at', 'first_response_at']);

        return view('users.show', [
            'user' => $user,
            'tickets' => $tickets,
            'stats' => [
                'opened' => $user->tickets()->count(),
                'open' => $user->tickets()->active()->count(),
                'resolved' => $resolved,
                'avg_first_response' => $responded->isEmpty()
                    ? null
                    : (int) round($responded->avg(fn (Ticket $ticket) => $ticket->created_at->diffInMinutes($ticket->first_response_at))),
            ],
            'replies' => TicketReply::query()
                ->where('user_id', $user->id)
                ->with('ticket:id,reference,subject')
                ->latest()
                ->limit(6)
                ->get(),
        ]);
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', [
            'user' => $user->load(['role', 'department']),
            'roles' => Role::query()->orderBy('name')->get(),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $this->validateUser($request, $user);

        if (($validated['password'] ?? null) === null) {
            unset($validated['password']);
        }

        // Never let an admin lock themselves out.
        if ($user->is($request->user())) {
            $validated['is_active'] = true;
        }

        $user->update($validated);

        AuditLogger::record('user.updated', $user, __(':admin updated the account for :name.', [
            'admin' => $request->user()->name,
            'name' => $user->name,
        ]), ['role_id' => $user->role_id, 'is_active' => $user->is_active]);

        return redirect()
            ->route('users.index')
            ->with('success', __(':name has been updated.', ['name' => $user->name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:190',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => [$user ? 'nullable' : 'required', 'string', 'confirmed', Password::defaults()],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'job_title' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (($validated['password'] ?? null) !== null) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['job_title'] = $validated['job_title'] ?? null;
        $validated['department_id'] = $validated['department_id'] ?? null;

        return $validated;
    }
}
