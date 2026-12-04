<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketStatusSetting;
use App\Support\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StatusSettingController extends Controller
{
    public function index(): View
    {
        return view('settings.statuses', [
            'statuses' => TicketStatusSetting::query()->orderBy('sort_order')->orderBy('id')->get(),
            'counts' => Ticket::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }

    public function update(Request $request, TicketStatusSetting $status): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $status->update($validated);

        AuditLogger::record('status.updated', $status, __(':admin updated the :name status.', [
            'admin' => $request->user()->name,
            'name' => $status->label(),
        ]), $validated);

        return back()->with('success', __(':name status updated.', ['name' => $status->label()]));
    }
}
