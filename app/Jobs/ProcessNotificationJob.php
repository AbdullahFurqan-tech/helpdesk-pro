<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\TicketNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Delivers one notification (database + mail) outside the request cycle.
 *
 * The job, not the notification, is the queued unit so every delivery shares
 * the same queue, retry policy and failure logging. If an account disappears
 * between dispatch and handling, or has been deactivated, the job is a no-op.
 */
class ProcessNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60];

    public function __construct(
        public ?User $recipient,
        public TicketNotification $notification,
    ) {
        $this->onQueue((string) config('helpdesk.notifications.queue', 'notifications'));
    }

    public function handle(): void
    {
        if ($this->recipient === null || ! $this->recipient->is_active) {
            return;
        }

        $this->recipient->notifyNow($this->notification);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Ticket notification could not be delivered.', [
            'recipient_id' => $this->recipient?->getKey(),
            'notification' => $this->notification::class,
            'ticket_id' => $this->notification->ticketId,
            'error' => $exception?->getMessage(),
        ]);
    }
}
