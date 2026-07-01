<?php

namespace App\Actions;

use App\Mail\AttendeeConfirmationMail;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Support\Facades\Mail;

/**
 * Registers (or re-registers) an attendee for an event and sends the one-off
 * confirmation email. Registration is idempotent per email so a double submit
 * never creates duplicates or sends duplicate confirmations.
 */
class RegisterAttendee
{
    public function handle(Event $event, string $name, string $email, string $status): Attendee
    {
        $email = mb_strtolower(trim($email));

        $attendee = $event->attendees()->firstOrNew(['email' => $email]);

        $isNew = ! $attendee->exists;
        $attendee->fill(['name' => $name, 'status' => $status]);
        $attendee->save();

        // Confirm only the first time we successfully add someone to the list.
        if ($isNew || $attendee->confirmation_sent_at === null) {
            Mail::to($attendee->email)->send(new AttendeeConfirmationMail($attendee));
            $attendee->forceFill(['confirmation_sent_at' => now()])->save();
        }

        return $attendee;
    }
}
