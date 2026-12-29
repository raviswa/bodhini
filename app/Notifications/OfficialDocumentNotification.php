<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Send a certificate or letter as a PDF attachment.
 *
 * The PDF travels base64 encoded so the queued message stays plain text.
 */
class OfficialDocumentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $schoolName,
        public ?string $replyTo,
        public string $recipientName,
        public string $subject,
        public string $message,
        public string $fileName,
        public string $encodedPdf,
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

        if ($this->replyTo !== null) {
            $mail->replyTo($this->replyTo, $this->schoolName);
        }

        return $mail
            ->salutation('Regards, '.$this->schoolName)
            ->attachData((string) base64_decode($this->encodedPdf, true), $this->fileName, ['mime' => 'application/pdf']);
    }
}
