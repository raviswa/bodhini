<?php

namespace App\Notifications;

use App\Enums\WorkInboxKind;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tell a member of staff that a request reached their inbox.
 *
 * The email names no person and carries no detail. The bell inside the app
 * shows who the request is about.
 */
class WorkInboxNotification extends Notification
{
    public function __construct(
        public WorkInboxKind $kind,
        public int $requestId,
        public int $schoolId,
        public string $schoolName,
        public string $title,
        public string $detail,
        public string $url,
        public bool $byMail = true,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->byMail ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->kind->announcement().' at '.$this->schoolName)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->kind->announcement().' for you at '.$this->schoolName.'.')
            ->action('Open the request', $this->url)
            ->line('It leaves your inbox by itself once it has been dealt with.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind->value,
            'request_id' => $this->requestId,
            'school_id' => $this->schoolId,
            'title' => $this->title,
            'detail' => $this->detail,
        ];
    }
}
