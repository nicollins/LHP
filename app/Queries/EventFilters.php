<?php

namespace App\Queries;

use App\Support\Geo\CityAnchors;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Immutable, validated snapshot of the listing filters. Keeping this separate
 * from the query builder means the same filter state can be echoed back to the
 * front-end and reused across the two visual pages.
 */
final readonly class EventFilters
{
    public function __construct(
        public ?string $status,
        public ?string $type,
        public ?string $city,
        public ?string $from,
        public ?string $to,
        public string $direction,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $status = self::cleanString($request->input('status'));
        $type = self::cleanString($request->input('type'));
        $city = self::cleanString($request->input('city'));

        // Only accept a city we actually know about.
        if ($city !== null && CityAnchors::find($city) === null) {
            $city = null;
        }

        $direction = strtolower((string) $request->input('direction')) === 'asc' ? 'asc' : 'desc';

        return new self(
            status: $status,
            type: $type,
            city: $city,
            from: self::cleanDate($request->input('from')),
            to: self::cleanDate($request->input('to')),
            direction: $direction,
        );
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'type' => $this->type,
            'city' => $this->city,
            'from' => $this->from,
            'to' => $this->to,
            'direction' => $this->direction,
        ];
    }

    private static function cleanString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function cleanDate(mixed $value): ?string
    {
        $value = self::cleanString($value);

        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
