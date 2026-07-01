<?php

namespace App\Support\Images;

use App\Contracts\EventImageResolver;
use App\Models\Event;

/**
 * Maps each event to locally-served placeholder artwork based on its category.
 *
 * Every category ships with a fixed set of SVG variants under
 * {@see self::DISK_PATH}. Each event deterministically receives the full set,
 * ordered by a hash of its id so neighbouring cards do not all lead with the
 * same picture. No external/hotlinked URLs are ever produced.
 *
 * Generate the underlying files with `php artisan events:make-placeholders`.
 */
final class CategoryEventImageResolver implements EventImageResolver
{
    public const VARIANTS = 3;

    public const CATEGORIES = [
        'concert', 'conference', 'meetup', 'workshop',
        'festival', 'sports', 'networking', 'exhibition',
    ];

    public const FALLBACK_CATEGORY = 'event';

    private const BASE_PATH = 'images/events';

    public function imagesFor(Event $event): array
    {
        $category = in_array($event->type, self::CATEGORIES, true)
            ? $event->type
            : self::FALLBACK_CATEGORY;

        $title = $event->title();

        // Deterministic rotation so the same event always leads with the same
        // image, but different events surface different variants first.
        $offset = (int) (abs(crc32($event->id)) % self::VARIANTS);

        $images = [];

        for ($i = 0; $i < self::VARIANTS; $i++) {
            $variant = (($offset + $i) % self::VARIANTS) + 1;

            $images[] = [
                'url' => asset(sprintf('%s/%s-%d.svg', self::BASE_PATH, $category, $variant)),
                'alt' => sprintf('%s — %s artwork %d', $title, ucfirst($category), $variant),
            ];
        }

        return $images;
    }
}
