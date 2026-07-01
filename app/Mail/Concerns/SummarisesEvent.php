<?php

namespace App\Mail\Concerns;

use App\Contracts\LocationResolver;
use App\Models\Event;

trait SummarisesEvent
{
    /**
     * Build the human-friendly event details shared by every event email.
     *
     * Times are presented in UTC with an explicit label — the canonical,
     * unambiguous reference for a global audience.
     *
     * @return array{title: string, when: string, where: string, url: string}
     */
    protected function eventSummary(Event $event): array
    {
        $location = app(LocationResolver::class)->resolve($event->latitude, $event->longitude);
        $startsAt = $event->startsAt();

        return [
            'title' => $event->title(),
            'when' => $startsAt !== null
                ? $startsAt->format('l, F j, Y \a\t g:i A').' UTC'
                : 'To be announced',
            'where' => $location?->label() ?? 'Location to be announced',
            'url' => route('events.show', $event),
        ];
    }
}
