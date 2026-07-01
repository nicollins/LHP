<?php

use App\Support\Geo\NearestCityLocationResolver;

beforeEach(function () {
    $this->resolver = new NearestCityLocationResolver;
});

it('resolves coordinates to the nearest known city', function () {
    // Jittered slightly off the New York anchor (40.7128, -74.0060).
    $location = $this->resolver->resolve(40.75, -73.98);

    expect($location)->not->toBeNull()
        ->and($location->city)->toBe('New York')
        ->and($location->country)->toBe('United States')
        ->and($location->label())->toBe('New York, United States');
});

it('resolves a European coordinate to the correct city', function () {
    $location = $this->resolver->resolve(48.87, 2.34); // near Paris

    expect($location?->city)->toBe('Paris')
        ->and($location?->country)->toBe('France');
});

it('returns null when coordinates are missing', function () {
    expect($this->resolver->resolve(null, null))->toBeNull()
        ->and($this->resolver->resolve(40.0, null))->toBeNull();
});
