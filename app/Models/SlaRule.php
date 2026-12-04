<?php

namespace App\Models;

use App\Enums\TicketPriority;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaRule extends Model
{
    protected $fillable = [
        'name',
        'priority',
        'department_id',
        'first_response_hours',
        'resolution_hours',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'first_response_hours' => 'integer',
            'resolution_hours' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function priorityEnum(): ?TicketPriority
    {
        return $this->priority === null ? null : TicketPriority::tryFrom($this->priority);
    }

    public function priorityLabel(): string
    {
        return $this->priorityEnum()?->label() ?? 'Any priority';
    }

    /**
     * Most specific active rule for the ticket being opened.
     */
    public static function resolve(TicketPriority $priority, ?int $departmentId = null): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($priority): void {
                $query->where('priority', $priority->value)->orWhereNull('priority');
            })
            ->where(function (Builder $query) use ($departmentId): void {
                $query->whereNull('department_id');

                if ($departmentId !== null) {
                    $query->orWhere('department_id', $departmentId);
                }
            })
            // Department-specific beats desk-wide, exact priority beats "any".
            ->orderByRaw('case when department_id is null then 1 else 0 end')
            ->orderByRaw('case when priority is null then 1 else 0 end')
            ->first();
    }
}
