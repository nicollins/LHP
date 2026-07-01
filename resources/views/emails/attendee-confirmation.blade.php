@component('mail::message')
# You're on the list, {{ $attendee->name }}!

We've saved your spot for **{{ $event['title'] }}**. Here are the details:

@component('mail::panel')
**When:** {{ $event['when'] }}
**Where:** {{ $event['where'] }}
**Status:** {{ ucfirst($attendee->status) }}
@endcomponent

We'll send you a reminder as the event approaches — once **3 days before** and again **24 hours before**.

@component('mail::button', ['url' => $event['url']])
View event details
@endcomponent

See you there,
{{ config('app.name') }}
@endcomponent
