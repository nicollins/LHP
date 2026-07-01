<?php

use App\Models\Event;
use App\Support\Images\CategoryEventImageResolver;

beforeEach(function () {
    $this->resolver = new CategoryEventImageResolver;
});

it('returns at least two locally-served images per event', function () {
    $event = new Event(['type' => 'concert', 'payload' => ['name' => 'Test']]);
    $event->id = '11111111-1111-1111-1111-111111111111';

    $images = $this->resolver->imagesFor($event);

    expect(count($images))->toBeGreaterThanOrEqual(2);

    foreach ($images as $image) {
        expect($image['url'])->toContain('/images/events/concert-')
            ->and($image['url'])->not->toStartWith('http://external')
            ->and($image['alt'])->toBeString();
    }
});

it('falls back to a generic category for unknown event types', function () {
    $event = new Event(['type' => 'unicorn-rodeo', 'payload' => ['name' => 'Odd']]);
    $event->id = '22222222-2222-2222-2222-222222222222';

    $images = $this->resolver->imagesFor($event);

    expect($images[0]['url'])->toContain('/images/events/event-');
});

it('is deterministic for a given event id', function () {
    $event = new Event(['type' => 'festival', 'payload' => ['name' => 'Fest']]);
    $event->id = '33333333-3333-3333-3333-333333333333';

    expect($this->resolver->imagesFor($event))->toBe($this->resolver->imagesFor($event));
});
