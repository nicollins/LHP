@component('mail::message')
# {{ $event['title'] }} {{ $headline }}

Hi {{ $attendee->name }}, this is a friendly reminder about the event you registered for.

@component('mail::panel')
**When:** {{ $event['when'] }}
**Where:** {{ $event['where'] }}
@endcomponent

@component('mail::button', ['url' => $event['url']])
View event details
@endcomponent

Looking forward to seeing you,
{{ config('app.name') }}
@endcomponent
