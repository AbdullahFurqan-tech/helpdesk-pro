<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Support\SlaTracker;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'subject',
        'description',
        'user_id',
        'assigned_to',
        'department_id',
        'category_id',
        'status',
        'priority',
        'due_at',
        'response_due_at',
        'sla_status',
        'escalated_at',
        'first_response_at',
        'last_reply_at',
        'resolved_at',
        'closed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'due_at' => 'datetime',
            'response_due_at' => 'datetime',
            'sla_status' => SlaStatus::class,
            'escalated_at' => 'datetime',
            'first_response_at' => 'datetime',
            'last_reply_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The reference is derived from the primary key, so it never collides.
        static::created(function (self $ticket): void {
            if (blank($ticket->reference)) {
                $ticket->forceFill([
                    'reference' => 'HD-'.str_pad((string) $ticket->getKey(), 6, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    /**
     * The requester who opened the ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias of requester(), matching the convention on the other models.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->requester();
    }

    /**
     * The agent currently handling the ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<TicketReply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class);
    }

    /**
     * @return HasOne<TicketReply, $this>
     */
    public function latestReply(): HasOne
    {
        return $this->hasOne(TicketReply::class)->latestOfMany();
    }

    /**
     * @return HasMany<TicketAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    /**
     * @return HasMany<TicketStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class);
    }

    /**
     * @return HasMany<TicketAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', TicketStatus::activeValues());
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeAssignedTo(Builder $query, User|int $user): void
    {
        $query->where('assigned_to', $user instanceof User ? $user->getKey() : $user);
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeUnassigned(Builder $query): void
    {
        $query->whereNull('assigned_to');
    }

    /**
     * Limit a query to the tickets this user is allowed to read.
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasPermission(Permission::ViewAllTickets)) {
            return;
        }

        if ($user->hasPermission(Permission::ViewAssignedTickets)) {
            $query->where(function (Builder $query) use ($user): void {
                $query->where('assigned_to', $user->getKey())->orWhereNull('assigned_to');
            });

            return;
        }

        $query->where('user_id', $user->getKey());
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && $this->due_at->isPast()
            && ! $this->status->isFinal();
    }

    /**
     * The response clock, stopped once a public staff reply landed.
     */
    public function responseSlaState(): SlaStatus
    {
        if ($this->first_response_at !== null || $this->status->isFinal()) {
            return SlaStatus::Normal;
        }

        return SlaTracker::state($this->response_due_at, $this->created_at);
    }

    /**
     * The resolution clock, stopped once the ticket was resolved.
     */
    public function resolutionSlaState(): SlaStatus
    {
        if ($this->resolved_at !== null || $this->status->isFinal()) {
            return SlaStatus::Normal;
        }

        return SlaTracker::state($this->due_at, $this->created_at);
    }

    /**
     * The live SLA state, always recomputed from the deadlines.
     */
    public function slaState(): SlaStatus
    {
        return SlaStatus::worst($this->responseSlaState(), $this->resolutionSlaState());
    }

    public function isSlaBreached(): bool
    {
        return $this->slaState() === SlaStatus::Breached;
    }

    public function isClosed(): bool
    {
        return $this->status === TicketStatus::Closed;
    }

    public function isFinal(): bool
    {
        return $this->status->isFinal();
    }
}
