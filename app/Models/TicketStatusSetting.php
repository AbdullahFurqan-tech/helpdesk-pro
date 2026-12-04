<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-editable settings for each ticket status.
 */
class TicketStatusSetting extends Model
{
    protected $table = 'ticket_statuses';

    protected $fillable = [
        'key',
        'description',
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
            'sort_order' => 'integer',
        ];
    }

    public function enum(): ?TicketStatus
    {
        return TicketStatus::tryFrom($this->key);
    }

    public function label(): string
    {
        return $this->enum()?->label() ?? ucfirst($this->key);
    }

    public function tone(): string
    {
        return $this->enum()?->tone() ?? 'slate';
    }

    public static function forKey(TicketStatus|string $status): ?self
    {
        $key = $status instanceof TicketStatus ? $status->value : $status;

        return static::query()->where('key', $key)->first();
    }
}
