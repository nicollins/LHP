<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BadgeCheck,
    CalendarDays,
    Clock,
    MapPin,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AttendeeForm from '@/components/events/AttendeeForm.vue';
import EventImageCarousel from '@/components/events/EventImageCarousel.vue';
import StatusBadge from '@/components/events/StatusBadge.vue';
import {
    formatDate,
    formatDateTime,
    formatPrice,
    formatTime,
    localTimeZone,
    relativeToNow,
} from '@/lib/datetime';
import type { EventDetail } from '@/types/events';

const props = defineProps<{ event: EventDetail }>();

const price = computed(() =>
    formatPrice(props.event.price, props.event.currency),
);
const countdown = computed(() => relativeToNow(props.event.starts_at));
const mapUrl = computed(() => {
    const { latitude, longitude } = props.event.coordinates;

    return latitude !== null && longitude !== null
        ? `https://www.openstreetmap.org/?mlat=${latitude}&mlon=${longitude}#map=13/${latitude}/${longitude}`
        : null;
});
</script>

<template>
    <Head :title="event.title" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6">
        <Link
            href="/events-visual-1"
            class="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to events
        </Link>

        <div class="aspect-[21/9] w-full animate-in duration-500 fade-in">
            <EventImageCarousel
                :images="event.images"
                rounded="rounded-2xl"
                :autoplay="true"
            />
        </div>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-[1fr_340px]">
            <div class="flex flex-col gap-6">
                <div class="flex flex-col gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium capitalize"
                        >
                            {{ event.type }}
                        </span>
                        <StatusBadge :status="event.status" />
                        <span
                            v-if="countdown"
                            class="text-xs font-medium text-primary"
                            >{{ countdown }}</span
                        >
                    </div>
                    <h1 class="text-3xl font-bold tracking-tight">
                        {{ event.title }}
                    </h1>
                    <p class="text-muted-foreground">{{ event.description }}</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div
                        class="flex items-start gap-3 rounded-xl border bg-card p-4"
                    >
                        <CalendarDays class="mt-0.5 size-5 text-primary" />
                        <div class="min-w-0">
                            <p class="text-sm font-medium">
                                {{ formatDate(event.starts_at) }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ formatTime(event.starts_at) }}
                            </p>
                        </div>
                    </div>
                    <div
                        class="flex items-start gap-3 rounded-xl border bg-card p-4"
                    >
                        <MapPin class="mt-0.5 size-5 text-primary" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">
                                {{ event.location?.label ?? 'Location TBA' }}
                            </p>
                            <p
                                v-if="event.venue"
                                class="truncate text-sm text-muted-foreground"
                            >
                                {{ event.venue }}
                            </p>
                            <a
                                v-if="mapUrl"
                                :href="mapUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-xs text-primary hover:underline"
                            >
                                View on map
                            </a>
                        </div>
                    </div>
                </div>

                <div
                    class="flex items-center gap-3 rounded-xl border bg-card p-4 text-sm"
                >
                    <Clock class="size-4 text-muted-foreground" />
                    <span class="text-muted-foreground">
                        Times shown in your timezone (<span
                            class="font-medium text-foreground"
                            >{{ localTimeZone() }}</span
                        >) — {{ formatDateTime(event.starts_at) }}
                    </span>
                </div>

                <div
                    v-if="event.organizer.name"
                    class="flex items-center gap-2 text-sm"
                >
                    <span class="text-muted-foreground">Organised by</span>
                    <span class="font-medium">{{ event.organizer.name }}</span>
                    <BadgeCheck
                        v-if="event.organizer.verified"
                        class="size-4 text-primary"
                    />
                </div>

                <div v-if="event.tags.length" class="flex flex-wrap gap-2">
                    <span
                        v-for="tag in event.tags"
                        :key="tag"
                        class="rounded-full border px-2.5 py-0.5 text-xs text-muted-foreground capitalize"
                    >
                        {{ tag }}
                    </span>
                </div>
            </div>

            <aside class="flex flex-col gap-4">
                <div class="rounded-2xl border bg-card p-5 shadow-sm">
                    <div class="mb-4 flex items-baseline justify-between">
                        <span class="text-2xl font-bold">{{
                            price || 'Free'
                        }}</span>
                        <span
                            class="flex items-center gap-1 text-sm text-muted-foreground"
                        >
                            <Users class="size-4" />
                            {{ event.attendees_count }} attending
                        </span>
                    </div>
                    <AttendeeForm :event-id="event.id" />
                </div>

                <div
                    v-if="event.attendees.length"
                    class="rounded-2xl border bg-card p-5 shadow-sm"
                >
                    <h2 class="mb-3 text-sm font-semibold">Who's coming</h2>
                    <ul class="flex flex-col gap-2">
                        <li
                            v-for="attendee in event.attendees"
                            :key="attendee.id"
                            class="flex items-center justify-between gap-2 text-sm"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="flex size-7 items-center justify-center rounded-full bg-primary/10 text-xs font-medium text-primary"
                                >
                                    {{ attendee.name.charAt(0).toUpperCase() }}
                                </span>
                                <span class="font-medium">{{
                                    attendee.name
                                }}</span>
                            </div>
                            <span
                                class="text-xs text-muted-foreground capitalize"
                                >{{ attendee.status }}</span
                            >
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</template>
