<?php

namespace App\Http\Controllers;

use App\Actions\RegisterAttendee;
use App\Http\Requests\StoreAttendeeRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;

class AttendeeController extends Controller
{
    public function store(StoreAttendeeRequest $request, Event $event, RegisterAttendee $register): RedirectResponse
    {
        $attendee = $register->handle(
            event: $event,
            name: $request->string('name')->toString(),
            email: $request->string('email')->toString(),
            status: $request->status(),
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => "You're on the list, {$attendee->name}! Check your inbox for confirmation.",
        ]);
    }
}
