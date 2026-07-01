<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $type
 * @property string $status
 * @property int|null $created_time
 * @property float|null $latitude
 * @property float|null $longitude
 * @property array<string, mixed> $payload
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'created_time' => 'integer',
    ];

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Attendee, $this>
     */
    public function attendees(): HasMany
    {
        return $this->hasMany(Attendee::class);
    }

    /**
     * Canonical start of the event. Timestamps are stored as UTC unix seconds.
     */
    public function startsAt(): ?CarbonImmutable
    {
        $starts = $this->payloadInt('schedule.starts_at') ?? $this->created_time;

        return $starts !== null ? CarbonImmutable::createFromTimestampUTC($starts) : null;
    }

    public function endsAt(): ?CarbonImmutable
    {
        $ends = $this->payloadInt('schedule.ends_at');

        return $ends !== null ? CarbonImmutable::createFromTimestampUTC($ends) : $this->startsAt();
    }

    public function title(): string
    {
        $name = data_get($this->payload, 'name');

        return is_string($name) && $name !== '' ? $name : Str::headline($this->type);
    }

    public function description(): string
    {
        $description = data_get($this->payload, 'description');

        if (is_string($description) && $description !== '') {
            return $description;
        }

        return sprintf('Join us for %s — a %s you won\'t want to miss.', $this->title(), $this->type);
    }

    private function payloadInt(string $key): ?int
    {
        $value = data_get($this->payload, $key);

        return is_numeric($value) ? (int) $value : null;
    }
}
