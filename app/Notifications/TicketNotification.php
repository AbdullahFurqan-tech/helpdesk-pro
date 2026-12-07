<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for every ticket notification.
 *
 * Only scalars are kept: the queue serialises this object, and the JSON payload
 * shown by the notification bell stays small and safe. Each concrete
 * notification supplies its own wording through a static factory, so the
 * listeners never build message strings themselves.
 */
abstract class TicketNotification extends Notification
{
    public function __construct(
        public int $ticketId,
        public string $reference,
        public string $subject,
        public string $message,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticketId,
            'reference' => $this->reference,
            'subject' => $this->subject,
            'message' => $this->message,
            'url' => $this->url(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->mailSubject())
            ->greeting(__('Hello :name,', ['name' => $notifiable->name ?? '']))
            ->line($this->message)
            ->action(__('View ticket'), $this->url())
            ->line(__(':ref — :subject', ['ref' => $this->reference, 'subject' => $this->subject]));
    }

    public function url(): string
    {
        return route('tickets.show', $this->ticketId);
    }

    abstract protected function mailSubject(): string;
}
