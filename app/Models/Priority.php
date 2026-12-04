<?php

namespace App\Models;

use App\Enums\TicketPriority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Admin-editable settings for each priority level.
 */
class Priority extends Model
{
    protected $fillable = [
        'key',
        'description',
        'first_response_hours',
        'resolution_hours',
        'sort_order',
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
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<SlaRule, $this>
     */
    public function slaRules(): HasMany
    {
        return $this->hasMany(SlaRule::class, 'priority', 'key');
    }

    public function enum(): ?TicketPriority
    {
        return TicketPriority::tryFrom($this->key);
    }

    public function label(): string
    {
        return $this->enum()?->label() ?? ucfirst($this->key);
    }

    public function tone(): string
    {
        return $this->enum()?->tone() ?? 'slate';
    }

    /**
     * Settings row for a priority, falling back to the enum defaults.
     */
    public static function forKey(TicketPriority|string $priority): ?self
    {
        $key = $priority instanceof TicketPriority ? $priority->value : $priority;

        return static::query()->where('key', $key)->first();
    }
}
