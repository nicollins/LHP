<?php

namespace App\Http\Resources;

use App\Models\Attendee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Public-safe attendee shape. Email addresses are masked so the roster can be
 * shown without leaking personal contact details.
 *
 * @mixin Attendee
 */
class AttendeeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Attendee $attendee */
        $attendee = $this->resource;

        return [
            'id' => $attendee->id,
            'name' => $attendee->name,
            'email' => $this->maskEmail($attendee->email),
            'status' => $attendee->status,
            'registered_at' => $attendee->created_at?->toIso8601String(),
        ];
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        if ($domain === '') {
            return Str::mask($email, '*', 1);
        }

        $visible = max(1, (int) ceil(mb_strlen($local) / 3));

        return Str::mask($local, '*', $visible).'@'.$domain;
    }
}
