<?php

namespace App\Listeners;

use App\Events\ResultsPublished;
use App\Models\Student;
use App\Notifications\ResultsPublishedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyStudentsOfPublishedResults implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(ResultsPublished $event): void
    {
        $students = Student::query()
            ->where('school_class_id', $event->schoolClass->id)
            ->where('status', Student::STATUS_ACTIVE)
            ->with(['user', 'guardians'])
            ->get();

        $notification = new ResultsPublishedNotification(
            $event->schoolClass,
            $event->academicSession,
            $event->term,
        );

        $recipients = $students
            ->flatMap(fn (Student $student) => collect([$student->user])->merge($student->guardians))
            ->filter()
            ->unique('id')
            ->values();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, $notification);
        }
    }
}
