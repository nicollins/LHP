<?php

namespace App\Enums;

/**
 * The two reminder cadences the brief calls for: three days out and 24 hours
 * out. Each case owns the data the rest of the system needs — its lead time,
 * the column that records when it was sent, and copy for the email.
 */
enum ReminderWindow: string
{
    case ThreeDay = '3-day';
    case TwentyFourHour = '24-hour';

    /**
     * Seconds before the event start that this reminder becomes due.
     */
    public function leadSeconds(): int
    {
        return match ($this) {
            self::ThreeDay => 3 * 86400,
            self::TwentyFourHour => 86400,
        };
    }

    /**
     * Attendee column that records when this reminder was sent.
     */
    public function sentColumn(): string
    {
        return match ($this) {
            self::ThreeDay => 'reminded_3_day_at',
            self::TwentyFourHour => 'reminded_24_hour_at',
        };
    }

    public function headline(): string
    {
        return match ($this) {
            self::ThreeDay => 'is just 3 days away',
            self::TwentyFourHour => 'is tomorrow',
        };
    }

    public function subjectLead(): string
    {
        return match ($this) {
            self::ThreeDay => 'In 3 days',
            self::TwentyFourHour => 'Tomorrow',
        };
    }
}
