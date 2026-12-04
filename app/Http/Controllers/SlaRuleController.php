<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Models\Department;
use App\Models\SlaRule;
use App\Support\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SlaRuleController extends Controller
{
    public function index(): View
    {
        return view('settings.sla', [
            'rules' => SlaRule::query()
                ->with('department')
                ->orderByRaw('case when priority is null then 1 else 0 end')
                ->orderBy('priority')
                ->orderBy('name')
                ->get(),
            'priorities' => TicketPriority::cases(),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRule($request);

        $rule = SlaRule::query()->create($validated);

        AuditLogger::record('sla.created', $rule, __(':admin created the :name SLA rule.', [
            'admin' => $request->user()->name,
            'name' => $rule->name,
        ]), $validated);

        return back()->with('success', __('SLA rule ":name" created.', ['name' => $rule->name]));
    }

    public function update(Request $request, SlaRule $rule): RedirectResponse
    {
        $validated = $this->validateRule($request);

        $rule->update($validated);

        AuditLogger::record('sla.updated', $rule, __(':admin updated the :name SLA rule.', [
            'admin' => $request->user()->name,
            'name' => $rule->name,
        ]), $validated);

        return back()->with('success', __('SLA rule ":name" updated.', ['name' => $rule->name]));
    }

    public function destroy(Request $request, SlaRule $rule): RedirectResponse
    {
        $name = $rule->name;
        $rule->delete();

        AuditLogger::record('sla.deleted', null, __(':admin deleted the :name SLA rule.', [
            'admin' => $request->user()->name,
            'name' => $name,
        ]));

        return back()->with('success', __('SLA rule ":name" deleted.', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRule(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'first_response_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'resolution_hours' => ['required', 'integer', 'min:1', 'max:2160'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['priority'] = $validated['priority'] ?? null;
        $validated['department_id'] = $validated['department_id'] ?? null;
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
