<?php

namespace App\Contracts;

use App\Models\Event;

interface EventImageResolver
{
    /**
     * Locally-served images for an event. Always returns two or more entries.
     *
     * @return list<array{url: string, alt: string}>
     */
    public function imagesFor(Event $event): array;
}
