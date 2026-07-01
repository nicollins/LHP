<?php

namespace App\Models;

use Database\Factories\AttendeeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $event_id
 * @property string $name
 * @property string $email
 * @property string $status
 * @property Carbon|null $confirmation_sent_at
 * @property Carbon|null $reminded_3_day_at
 * @property Carbon|null $reminded_24_hour_at
 */
class Attendee extends Model
{
    /** @use HasFactory<AttendeeFactory> */
    use HasFactory;

    use HasUuids;

    public const STATUS_INTERESTED = 'interested';

    public const STATUS_ATTENDING = 'attending';

    public const STATUSES = [self::STATUS_INTERESTED, self::STATUS_ATTENDING];

    protected $guarded = [];

    protected $casts = [
        'confirmation_sent_at' => 'datetime',
        'reminded_3_day_at' => 'datetime',
        'reminded_24_hour_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
