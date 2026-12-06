<?php

namespace App\Notifications;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Term;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResultsPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public SchoolClass $schoolClass,
        public AcademicSession $academicSession,
        public Term $term,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your results have been published')
            ->greeting('Hello '.$notifiable->name.',')
            ->line(sprintf(
                'Results for %s — %s (%s) have been published.',
                $this->schoolClass->display_name,
                $this->term->name,
                $this->academicSession->name,
            ))
            ->line('You can now log in to view and download the report card.')
            ->action('View results', url('/dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Results published',
            'school_class_id' => $this->schoolClass->id,
            'academic_session_id' => $this->academicSession->id,
            'term_id' => $this->term->id,
            'message' => sprintf(
                'Results for %s (%s) are now available.',
                $this->schoolClass->display_name,
                $this->term->name,
            ),
        ];
    }
}
