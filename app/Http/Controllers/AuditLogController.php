<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', 'string', 'max:60'],
        ]);

        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        return view('audit.index', [
            'logs' => AuditLog::query()
                ->with(['user', 'subject'])
                ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where('description', 'like', "%{$term}%"))
                ->when($filters['event'] ?? null, fn (Builder $query, string $event) => $query->where('event', $event))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'filters' => $filters,
            'events' => AuditLog::query()->distinct()->orderBy('event')->pluck('event'),
            'total' => AuditLog::query()->count(),
        ]);
    }
}
