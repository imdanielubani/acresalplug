<?php

namespace App\Notifications;

use App\Models\EiaApplication;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationStatusUpdated extends Notification
{
    public function __construct(
        public EiaApplication $application,
        public string $message,
        public ?string $comment = null,
        public ?int $reviewId = null,
        public ?array $attachment = null,
    ) {}

    // Database first, so the dashboard message is saved even if the mail server is down
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ref = $this->application->reference_no ?? '#'.$this->application->id;

        $mail = (new MailMessage)
            ->subject("Update on your application {$ref}")
            ->greeting("Hello {$notifiable->name},")
            ->line($this->message);

        if ($this->comment) {
            $mail->line('Comment from the reviewer:')->line($this->comment);
        }

        return $mail
            ->action('View application', route('applications.show', $this->application))
            ->line('Thank you for using Acresal.');
    }

    // Stored in the notifications table and shown on the dashboard and the detail page
    public function toArray(object $notifiable): array
    {
        $payload = [
            'message' => $this->message,
            'comment' => $this->comment,
            'application_id' => $this->application->id,
            'phase' => $this->application->current_phase->value,
            'url' => route('applications.show', $this->application),
        ];

        if ($this->reviewId !== null) {
            $payload['review_id'] = $this->reviewId;
        }

        if (! empty($this->attachment)) {
            $payload['attachment'] = $this->attachment;
        }

        return $payload;
    }
}