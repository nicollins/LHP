<?php

namespace App\Contracts;

use App\Support\Geo\Location;

interface LocationResolver
{
    /**
     * Turn a coordinate pair into a human-readable location, or null when the
     * coordinates are missing/unresolvable.
     */
    public function resolve(?float $latitude, ?float $longitude): ?Location;
}
