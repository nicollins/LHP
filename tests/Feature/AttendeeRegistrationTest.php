<?php

use App\Mail\AttendeeConfirmationMail;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function upcomingEvent(): Event
{
    return Event::factory()->for(User::factory())->create([
        'status' => 'published',
        'created_time' => now()->addDays(10)->timestamp,
    ]);
}

it('registers an attendee and sends a confirmation email', function () {
    Mail::fake();
    $event = upcomingEvent();

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'status' => 'attending',
    ])->assertRedirect();

    $this->assertDatabaseHas('attendees', [
        'event_id' => $event->id,
        'email' => 'ada@example.com',
        'status' => 'attending',
    ]);

    expect(Attendee::first()->confirmation_sent_at)->not->toBeNull();
    Mail::assertQueued(AttendeeConfirmationMail::class);
});

it('does not create duplicate attendees or resend confirmation', function () {
    Mail::fake();
    $event = upcomingEvent();

    $payload = ['name' => 'Ada', 'email' => 'ada@example.com', 'status' => 'interested'];
    $this->post(route('events.attendees.store', $event), $payload);
    $this->post(route('events.attendees.store', $event), $payload);

    expect(Attendee::count())->toBe(1);
    Mail::assertQueued(AttendeeConfirmationMail::class, 1);
});

it('validates the registration form', function () {
    $event = upcomingEvent();

    $this->post(route('events.attendees.store', $event), ['name' => '', 'email' => 'not-an-email'])
        ->assertSessionHasErrors(['name', 'email']);

    expect(Attendee::count())->toBe(0);
});
