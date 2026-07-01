<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Detail-page presentation: the full listing payload plus organiser, venue
 * capacity and the (already public-safe) attendee roster.
 *
 * @mixin Event
 */
class EventDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        return [
            ...(new EventResource($event))->toArray($request),
            'organizer' => [
                'name' => data_get($event->payload, 'organizer.name'),
                'verified' => (bool) data_get($event->payload, 'organizer.verified', false),
            ],
            'capacity' => $this->intOrNull(data_get($event->payload, 'venue.capacity')),
            'tags' => array_values(array_filter((array) data_get($event->payload, 'tags', []), 'is_string')),
            'attendees' => AttendeeResource::collection($this->whenLoaded('attendees')),
            'attendees_count' => $this->whenCounted('attendees'),
        ];
    }

    private function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
