<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends a mailable to one account, off the request cycle.
 *
 * The mailable and the recipient are both serialisable (scalars and a model),
 * so a slow or failing mail server never blocks a ticket being saved.
 */
class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public function __construct(
        public ?User $recipient,
        public Mailable $mailable,
    ) {
        $this->onQueue((string) config('helpdesk.notifications.queue', 'notifications'));
    }

    public function handle(): void
    {
        if ($this->recipient === null || ! $this->recipient->is_active) {
            return;
        }

        Mail::to($this->recipient->email, $this->recipient->name)->send($this->mailable);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Ticket email could not be sent.', [
            'recipient_id' => $this->recipient?->getKey(),
            'mailable' => $this->mailable::class,
            'error' => $exception?->getMessage(),
        ]);
    }
}
