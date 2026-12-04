<?php

namespace App\Notifications;

use App\Models\EiaApplication;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminApplicationActivity extends Notification
{
    public function __construct(
        public EiaApplication $application,
        public string $message,
        public bool $actionRequired = false,
        public ?string $comment = null,
    ) {}

    // Dashboard notification always; email only when admins must act.
    // Database sits first so a mail failure never blocks saving the notification.
    public function via(object $notifiable): array
    {
        return $this->actionRequired ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ref = $this->application->reference_no ?? '#'.$this->application->id;

        $mail = (new MailMessage)
            ->subject("Action required: EIA application {$ref}")
            ->greeting("Hello {$notifiable->name},")
            ->line($this->message);

        if ($this->comment) {
            $mail->line('Details:')->line($this->comment);
        }

        return $mail
            ->action('Review application', route('applications.show', $this->application))
            ->line('Thank you for using Acresal.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'comment' => $this->comment,
            'application_id' => $this->application->id,
            'phase' => $this->application->current_phase->value,
            'action_required' => $this->actionRequired,
            'url' => route('applications.show', $this->application),
        ];
    }
}