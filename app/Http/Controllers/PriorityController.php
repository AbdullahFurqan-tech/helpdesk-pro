<?php

namespace App\Http\Controllers;

use App\Models\Priority;
use App\Models\Ticket;
use App\Support\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PriorityController extends Controller
{
    public function index(): View
    {
        return view('settings.priorities', [
            'priorities' => Priority::query()
                ->with(['slaRules.department'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
            'counts' => Ticket::query()
                ->selectRaw('priority, count(*) as total')
                ->groupBy('priority')
                ->pluck('total', 'priority'),
        ]);
    }

    public function update(Request $request, Priority $priority): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:300'],
            'first_response_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'resolution_hours' => ['required', 'integer', 'min:1', 'max:2160'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['resolution_hours'] < $validated['first_response_hours']) {
            return back()->with('error', __('The resolution target must be longer than the first response target.'));
        }

        $priority->update($validated);

        AuditLogger::record('priority.updated', $priority, __(':admin updated the :name priority targets.', [
            'admin' => $request->user()->name,
            'name' => $priority->label(),
        ]), $validated);

        return back()->with('success', __(':name priority updated.', ['name' => $priority->label()]));
    }
}
