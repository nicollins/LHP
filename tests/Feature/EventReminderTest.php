<?php

use App\Enums\ReminderWindow;
use App\Mail\EventReminderMail;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\User;
use App\Services\EventReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function eventStartingIn(int $seconds): Event
{
    return Event::factory()->for(User::factory())->create([
        'status' => 'published',
        'created_time' => now()->timestamp + $seconds,
    ]);
}

it('sends the 3-day reminder to attendees of events three days out', function () {
    Mail::fake();
    $event = eventStartingIn(2 * 86400 + 3600); // ~2 days out (within 3-day window, outside 24h)
    Attendee::factory()->for($event)->create();

    $sent = app(EventReminderService::class)->dispatchWindow(ReminderWindow::ThreeDay);

    expect($sent)->toBe(1);
    Mail::assertQueued(EventReminderMail::class, 1);
    expect($event->attendees()->first()->reminded_3_day_at)->not->toBeNull();
});

it('does not send the 24-hour reminder too early', function () {
    Mail::fake();
    $event = eventStartingIn(2 * 86400); // 2 days out
    Attendee::factory()->for($event)->create();

    $sent = app(EventReminderService::class)->dispatchWindow(ReminderWindow::TwentyFourHour);

    expect($sent)->toBe(0);
    Mail::assertNothingQueued();
});

it('sends both reminders for an event within 24 hours and is idempotent', function () {
    Mail::fake();
    $event = eventStartingIn(12 * 3600); // 12 hours out
    Attendee::factory()->for($event)->create();

    $service = app(EventReminderService::class);
    $first = $service->dispatchDue();

    expect($first)->toBe(['3-day' => 1, '24-hour' => 1]);
    Mail::assertQueued(EventReminderMail::class, 2);

    // Running again sends nothing — reminders are tracked per attendee.
    $second = $service->dispatchDue();
    expect($second)->toBe(['3-day' => 0, '24-hour' => 0]);
    Mail::assertQueued(EventReminderMail::class, 2);
});

it('skips reminders for cancelled events', function () {
    Mail::fake();
    $event = eventStartingIn(12 * 3600);
    $event->update(['status' => 'cancelled']);
    Attendee::factory()->for($event)->create();

    app(EventReminderService::class)->dispatchDue();

    Mail::assertNothingQueued();
});
