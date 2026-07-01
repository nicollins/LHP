<?php

namespace App\Queries;

use App\Models\Event;
use App\Support\Geo\CityAnchors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * Builds the filtered, paginated event listing.
 *
 * All filters map onto indexed columns (status, created_time, latitude/
 * longitude) so the query stays responsive against the multi-million row
 * seeded dataset.
 */
final class EventListingQuery
{
    /**
     * Half-width of the geo bounding box, in degrees. The seeder jitters events
     * within ±0.5° of a city anchor, so 0.55° captures a city's events without
     * bleeding into neighbours.
     */
    private const CITY_BOX = 0.55;

    /**
     * @return LengthAwarePaginator<int, Event>
     */
    public function paginate(EventFilters $filters, int $perPage = 24): LengthAwarePaginator
    {
        return $this->apply(Event::query(), $filters)
            ->withCount('attendees')
            ->orderBy('created_time', $filters->direction === 'asc' ? 'asc' : 'desc')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    public function apply(Builder $query, EventFilters $filters): Builder
    {
        return $query
            ->when($filters->status, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters->type, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters->from, fn (Builder $q, string $from) => $q->where('created_time', '>=', Carbon::parse($from)->startOfDay()->utc()->timestamp))
            ->when($filters->to, fn (Builder $q, string $to) => $q->where('created_time', '<=', Carbon::parse($to)->endOfDay()->utc()->timestamp))
            ->when($filters->city, function (Builder $q, string $city) {
                $anchor = CityAnchors::find($city);

                if ($anchor === null) {
                    return $q;
                }

                return $q
                    ->whereBetween('latitude', [$anchor['lat'] - self::CITY_BOX, $anchor['lat'] + self::CITY_BOX])
                    ->whereBetween('longitude', [$anchor['lng'] - self::CITY_BOX, $anchor['lng'] + self::CITY_BOX]);
            });
    }
}
