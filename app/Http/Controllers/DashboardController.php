<?php

namespace App\Http\Controllers;

use App\Http\Resources\EventResource;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Weeks to project forward in the "upcoming volume" chart.
     */
    private const FORECAST_WEEKS = 8;

    public function index(): Response
    {
        $now = Carbon::now();

        return Inertia::render('Dashboard', [
            'metrics' => $this->metrics($now),
            'upcoming' => $this->upcomingEvents($now),
            'recentRegistrations' => $this->recentRegistrations(),
        ]);
    }

    /**
     * Expensive aggregates over the (potentially huge) events table, cached for
     * a few minutes so the dashboard stays snappy at any dataset size.
     *
     * @return array<string, mixed>
     */
    private function metrics(Carbon $now): array
    {
        $nowTs = $now->getTimestamp();

        return Cache::remember("dashboard:metrics:{$this->bucket($now)}", now()->addMinutes(5), function () use ($nowTs) {
            $byStatus = Event::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $byType = Event::query()
                ->selectRaw('type, COUNT(*) as total')
                ->groupBy('type')
                ->orderByDesc('total')
                ->pluck('total', 'type');

            return [
                'total_events' => (int) $byStatus->sum(),
                'upcoming_events' => Event::where('created_time', '>=', $nowTs)->count(),
                'published_events' => (int) ($byStatus['published'] ?? 0),
                'total_attendees' => Attendee::count(),
                'by_status' => $this->labelled($byStatus),
                'by_type' => $this->labelled($byType),
                'weekly_forecast' => $this->weeklyForecast($nowTs),
            ];
        });
    }

    /**
     * Number of events starting in each of the next FORECAST_WEEKS weeks.
     * A single indexed range scan buckets the rows with conditional sums.
     *
     * @return list<array{label: string, count: int}>
     */
    private function weeklyForecast(int $nowTs): array
    {
        $week = 7 * 24 * 3600;
        $columns = [];
        $bindings = [];

        for ($i = 0; $i < self::FORECAST_WEEKS; $i++) {
            $from = $nowTs + ($i * $week);
            $to = $from + $week;
            $columns[] = "SUM(CASE WHEN created_time >= ? AND created_time < ? THEN 1 ELSE 0 END) as w{$i}";
            $bindings[] = $from;
            $bindings[] = $to;
        }

        $row = DB::table('events')
            ->whereBetween('created_time', [$nowTs, $nowTs + (self::FORECAST_WEEKS * $week)])
            ->selectRaw(implode(', ', $columns), $bindings)
            ->first();

        $forecast = [];
        for ($i = 0; $i < self::FORECAST_WEEKS; $i++) {
            $forecast[] = [
                'label' => $i === 0 ? 'This week' : "+{$i}w",
                'count' => (int) ($row->{"w{$i}"} ?? 0),
            ];
        }

        return $forecast;
    }

    /**
     * @return list<mixed>
     */
    private function upcomingEvents(Carbon $now): array
    {
        $events = Event::query()
            ->where('status', 'published')
            ->where('created_time', '>=', $now->getTimestamp())
            ->withCount('attendees')
            ->orderBy('created_time')
            ->limit(6)
            ->get();

        return array_values(EventResource::collection($events)->resolve());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentRegistrations(): array
    {
        return Attendee::query()
            ->with('event')
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Attendee $a) => [
                'id' => $a->id,
                'name' => $a->name,
                'status' => $a->status,
                'event_id' => $a->event_id,
                'event_title' => $a->event?->title() ?? 'Event',
                'registered_at' => $a->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<array-key, mixed>  $counts
     * @return array<int, array{key: string, count: int}>
     */
    private function labelled(Collection $counts): array
    {
        return $counts->map(fn ($count, $key) => ['key' => (string) $key, 'count' => (int) $count])
            ->values()
            ->all();
    }

    /**
     * 5-minute cache bucket so keys rotate with the TTL.
     */
    private function bucket(Carbon $now): int
    {
        return (int) floor($now->getTimestamp() / 300);
    }
}
