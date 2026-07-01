<?php

namespace App\Http\Controllers;

use App\Http\Resources\EventDetailResource;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Queries\EventFilters;
use App\Queries\EventListingQuery;
use App\Support\Geo\CityAnchors;
use App\Support\Images\CategoryEventImageResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __construct(private readonly EventListingQuery $listing) {}

    /**
     * Compact table listing — the same feed rendered as a dense data view.
     */
    public function index(Request $request): Response
    {
        return $this->renderListing('Events/Index', $request);
    }

    /**
     * Card-grid gallery ("Event Visuals 1").
     */
    public function visualOne(Request $request): Response
    {
        return $this->renderListing('Events/VisualOne', $request, upcoming: true);
    }

    /**
     * Chronological timeline ("Event Visuals 2").
     */
    public function visualTwo(Request $request): Response
    {
        return $this->renderListing('Events/VisualTwo', $request, upcoming: true);
    }

    /**
     * JSON feed shared by both visual pages for filtering and infinite scroll.
     */
    public function data(Request $request): JsonResponse
    {
        $filters = EventFilters::fromRequest($request);
        $page = $this->listing->paginate($filters);

        return EventResource::collection($page->getCollection())
            ->additional([
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                ],
            ])
            ->response();
    }

    public function show(Request $request, Event $event): Response
    {
        $event->loadCount('attendees')
            ->load(['attendees' => fn ($q) => $q->latest()->limit(50)]);

        return Inertia::render('Events/Show', [
            'event' => (new EventDetailResource($event))->resolve($request),
        ]);
    }

    private function renderListing(string $component, Request $request, bool $upcoming = false): Response
    {
        // Default the browse to "what's coming up": upcoming events, soonest
        // first. Users can widen the date range to explore past events.
        if ($upcoming && ! $request->filled('from') && ! $request->filled('to')) {
            $request->merge(['from' => now()->toDateString(), 'direction' => 'asc']);
        }

        $filters = EventFilters::fromRequest($request);
        $page = $this->listing->paginate($filters);

        return Inertia::render($component, [
            'filters' => $filters->toArray(),
            'options' => $this->filterOptions(),
            'initial' => [
                'data' => EventResource::collection($page->getCollection())->resolve($request),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                ],
            ],
        ]);
    }

    /**
     * @return array{statuses: list<string>, types: list<string>, cities: list<array{value: string, label: string}>}
     */
    private function filterOptions(): array
    {
        return [
            'statuses' => ['published', 'sold_out', 'draft', 'cancelled'],
            'types' => CategoryEventImageResolver::CATEGORIES,
            'cities' => array_map(
                static fn (array $c) => ['value' => $c['key'], 'label' => $c['label']],
                CityAnchors::all(),
            ),
        ];
    }
}
