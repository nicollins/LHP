<?php

namespace App\Http\Resources;

use App\Contracts\EventImageResolver;
use App\Contracts\LocationResolver;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Listing-shaped presentation of an event: everything a card or timeline row
 * needs, with coordinates already resolved to a human-readable location and
 * images resolved to local URLs.
 *
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        $location = app(LocationResolver::class)->resolve($event->latitude, $event->longitude);
        $startsAt = $event->startsAt();
        $endsAt = $event->endsAt();

        return [
            'id' => $event->id,
            'title' => $event->title(),
            'description' => $event->description(),
            'type' => $event->type,
            'status' => $event->status,
            'starts_at' => $startsAt?->toIso8601String(),
            'ends_at' => $endsAt?->toIso8601String(),
            'location' => $location?->toArray(),
            'coordinates' => [
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
            ],
            'venue' => data_get($event->payload, 'venue.name'),
            'price' => $this->price($event),
            'currency' => data_get($event->payload, 'pricing.currency', 'USD'),
            'images' => app(EventImageResolver::class)->imagesFor($event),
            'attendees_count' => $this->whenCounted('attendees'),
        ];
    }

    private function price(Event $event): ?float
    {
        $price = data_get($event->payload, 'pricing.min_price');

        return is_numeric($price) ? round((float) $price, 2) : null;
    }
}
