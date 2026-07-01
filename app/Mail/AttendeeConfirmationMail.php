<?php

namespace App\Mail;

use App\Mail\Concerns\SummarisesEvent;
use App\Models\Attendee;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AttendeeConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SummarisesEvent;

    public function __construct(public Attendee $attendee) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You're on the list for {$this->attendee->event->title()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.attendee-confirmation',
            with: [
                'attendee' => $this->attendee,
                'event' => $this->eventSummary($this->attendee->event),
            ],
        );
    }
}
