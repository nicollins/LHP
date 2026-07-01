<?php

namespace App\Mail;

use App\Enums\ReminderWindow;
use App\Mail\Concerns\SummarisesEvent;
use App\Models\Attendee;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SummarisesEvent;

    public function __construct(
        public Attendee $attendee,
        public ReminderWindow $window,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->window->subjectLead()}: {$this->attendee->event->title()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.event-reminder',
            with: [
                'attendee' => $this->attendee,
                'event' => $this->eventSummary($this->attendee->event),
                'headline' => $this->window->headline(),
            ],
        );
    }
}
