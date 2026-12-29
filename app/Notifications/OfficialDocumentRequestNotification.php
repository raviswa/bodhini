<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Tell the school about a new document request, or the requester that it was declined.
 */
class OfficialDocumentRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $schoolName,
        public ?string $replyTo,
        public string $recipientName,
        public string $subject,
        public string $message,
        public ?string $url = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subject)
            ->greeting($this->recipientName === '' ? 'Hello,' : 'Dear '.$this->recipientName.',');

        foreach (preg_split('/\R{2,}/', trim($this->message)) ?: [] as $paragraph) {
            if (trim($paragraph) !== '') {
                $mail->line(new HtmlString(nl2br(e(trim($paragraph)))));
            }
        }

        if ($this->url !== null) {
            $mail->action('Open request', $this->url);
        }

        if ($this->replyTo !== null) {
            $mail->replyTo($this->replyTo);
        }

        return $mail->salutation('Regards, '.$this->schoolName);
    }
}
