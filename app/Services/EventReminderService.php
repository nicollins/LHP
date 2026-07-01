<?php

namespace App\Services;

use App\Enums\ReminderWindow;
use App\Mail\EventReminderMail;
use App\Models\Attendee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the "3 days before" and "24 hours before" reminders.
 *
 * Each cadence is tracked by its own timestamp column on the attendee, so the
 * command is safe to run as often as you like (idempotent) and never sends the
 * same reminder twice — even if it runs late or overlaps a window.
 */
class EventReminderService
{
    /**
     * Dispatch every reminder that is currently due.
     *
     * @return array<string, int> sent count keyed by window value
     */
    public function dispatchDue(): array
    {
        $results = [];

        foreach (ReminderWindow::cases() as $window) {
            $results[$window->value] = $this->dispatchWindow($window);
        }

        return $results;
    }

    public function dispatchWindow(ReminderWindow $window): int
    {
        $now = Carbon::now();
        $nowTs = $now->getTimestamp();
        $cutoffTs = $now->getTimestamp() + $window->leadSeconds();
        $column = $window->sentColumn();

        $sent = 0;

        Attendee::query()
            ->whereNull($column)
            ->whereHas('event', fn (Builder $q) => $q
                ->whereBetween('created_time', [$nowTs, $cutoffTs])
                ->where('status', '!=', 'cancelled'))
            ->with('event')
            ->chunkById(250, function ($attendees) use ($window, $column, &$sent) {
                foreach ($attendees as $attendee) {
                    Mail::to($attendee->email)->send(new EventReminderMail($attendee, $window));
                    $attendee->forceFill([$column => now()])->save();
                    $sent++;
                }
            });

        return $sent;
    }
}
