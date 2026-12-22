<?php

namespace App\Notifications;

use App\Models\StudentGuardianLeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tell the class teacher (or campus office) that a guardian reported an absence.
 */
class GuardianLeaveRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public StudentGuardianLeaveRequest $leave) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->leave->loadMissing('studentRecord.user');
        $child = $this->leave->studentRecord->user->name ?? 'A learner';

        return (new MailMessage)
            ->subject('Absence request for '.$child)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($child.' has an absence request for '.$this->leave->rangeLabel().'.')
            ->line($this->leave->note ? 'Note: '.$this->leave->note : 'No note was added.')
            ->action('Open absence requests', route('guardian-leave.index'))
            ->line('Accepting the request marks those days on the attendance register.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->leave->loadMissing('studentRecord.user');

        return [
            'leave_id' => $this->leave->id,
            'student_record_id' => $this->leave->student_record_id,
            'child_name' => $this->leave->studentRecord->user->name,
            'leave_date' => $this->leave->leave_date->toDateString(),
            'leave_until' => $this->leave->leave_until->toDateString(),
            'note' => $this->leave->note,
        ];
    }
}
