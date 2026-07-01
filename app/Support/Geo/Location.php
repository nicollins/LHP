<?php

namespace App\Support\Geo;

/**
 * Immutable, human-readable representation of a coordinate pair.
 */
final readonly class Location
{
    public function __construct(
        public string $city,
        public string $country,
        public float $latitude,
        public float $longitude,
    ) {}

    public function label(): string
    {
        return "{$this->city}, {$this->country}";
    }

    /**
     * @return array{city: string, country: string, label: string, latitude: float, longitude: float}
     */
    public function toArray(): array
    {
        return [
            'city' => $this->city,
            'country' => $this->country,
            'label' => $this->label(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
