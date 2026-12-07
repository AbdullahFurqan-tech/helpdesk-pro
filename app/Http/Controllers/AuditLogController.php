<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /** Map internal dots like `ticket.closed` to a human label. */
    public static function humanLabel(string $raw): string
    {
        return class_exists(AuditEvent::class)
            ? AuditEvent::for($raw)->label()
            : self::defaultLabel($raw);
    }

    /**
     * Present the distinct events for this desk without the internal dots.
     */
    public static function defaultLabel(string $raw): string
    {
        return str(\str_replace('_', ' ', str_replace('.', ' ', $raw)))
            ->title()
            ->replaceMatches('/^Ticket([A-Z])/', fn ($m) => 'ticket' . strtolower($m->toString()))
            ->replaceMatches('/^User([A-Z])/', fn ($m) => 'user' . strtolower($m->toString()))
            ->replaceMatches('/^Tag([A-Z])/', fn ($m) => 'tag' . strtolower($m->toString()))
            ->replaceMatches('/^Sla([A-Z])/', fn ($m) => 'sla' . strtolower($m->toString()))
            ->replaceMatches('/^Department([A-Z])/', fn ($m) => 'department' . strtolower($m->toString()))
            ->replaceMatches('/^Category([A-Z])/', fn ($m) => 'category' . strtolower($m->toString()))
            ->replaceMatches('/^Role([A-Z])/', fn ($m) => 'role' . strtolower($m->toString()))
            ->replaceMatches('/^Priority([A-Z])/', fn ($m) => 'priority' . strtolower($m->toString()))
            ->replaceMatches('/^Status([A-Z])/', fn ($m) => 'status' . strtolower($m->toString()))
            ->toString();
    }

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
            'events' => AuditLog::query()->distinct()->pluck('event')->mapWithKeys(fn (string $event) => [AuditEvent::for($event)->label() => $event])->sortKeys()->all(),
            'total' => AuditLog::query()->count(),
        ]);
    }
}
