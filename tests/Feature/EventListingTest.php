<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeEvent(array $overrides = []): Event
{
    $user = User::factory()->create();

    return Event::factory()->for($user)->create(array_merge([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => 1_700_000_000,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => [
            'name' => 'Global Tech Summit',
            'description' => 'A premier gathering.',
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
            'pricing' => ['currency' => 'USD', 'min_price' => 49.5],
            'venue' => ['name' => 'The Grand Hall', 'capacity' => 1000],
        ],
    ], $overrides));
}

it('renders the events index with filter options and an initial page', function () {
    makeEvent();

    $this->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Index')
            ->has('options.statuses', 4)
            ->has('options.types')
            ->has('options.cities')
            ->has('filters')
            ->has('initial.data')
            ->has('initial.meta'));
});

it('returns a resourced, paginated json feed', function () {
    makeEvent();

    $this->getJson(route('events.data'))
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'type', 'status', 'starts_at', 'location', 'coordinates', 'images']],
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ])
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.type', 'concert')
        ->assertJsonPath('data.0.title', 'Global Tech Summit')
        ->assertJsonPath('data.0.location.label', 'New York, United States')
        ->assertJsonPath('data.0.coordinates.latitude', 40.7128);
});

it('serves two or more local images per event', function () {
    makeEvent();

    $response = $this->getJson(route('events.data'))->assertOk();
    $images = $response->json('data.0.images');

    expect(count($images))->toBeGreaterThanOrEqual(2);
    expect($images[0]['url'])->toContain('/images/events/');
});

it('filters the feed by status', function () {
    makeEvent(['status' => 'published']);
    makeEvent(['status' => 'cancelled']);

    $this->getJson(route('events.data', ['status' => 'cancelled']))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.status', 'cancelled');
});

it('filters the feed by location', function () {
    makeEvent(['latitude' => 40.7128, 'longitude' => -74.0060]); // New York
    makeEvent(['latitude' => 48.8566, 'longitude' => 2.3522]);  // Paris

    $this->getJson(route('events.data', ['city' => 'paris-france']))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.location.city', 'Paris');
});

it('filters the feed by date range', function () {
    makeEvent(['created_time' => strtotime('2024-01-15')]);
    makeEvent(['created_time' => strtotime('2025-06-15')]);

    $this->getJson(route('events.data', ['from' => '2025-01-01']))
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

it('shows an event detail page with presented data', function () {
    $event = makeEvent();

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.id', $event->id)
            ->where('event.title', 'Global Tech Summit')
            ->where('event.location.city', 'New York')
            ->has('event.images')
            ->has('event.attendees'));
});

it('renders the two visualization pages and the dashboard without authentication', function () {
    $this->get(route('events.visual1'))->assertOk();
    $this->get(route('events.visual2'))->assertOk();
    $this->get(route('dashboard'))->assertOk();
});
