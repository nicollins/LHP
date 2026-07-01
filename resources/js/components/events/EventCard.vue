<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays, MapPin, Users } from '@lucide/vue';
import { computed } from 'vue';
import EventImageCarousel from '@/components/events/EventImageCarousel.vue';
import StatusBadge from '@/components/events/StatusBadge.vue';
import {
    formatDate,
    formatPrice,
    formatTime,
    relativeToNow,
} from '@/lib/datetime';
import type { EventListItem } from '@/types/events';

const props = defineProps<{ event: EventListItem }>();

const price = computed(() =>
    formatPrice(props.event.price, props.event.currency),
);
const countdown = computed(() => relativeToNow(props.event.starts_at));
</script>

<template>
    <Link
        :href="`/events/${event.id}`"
        class="group flex flex-col overflow-hidden rounded-xl border bg-card text-card-foreground shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
    >
        <div class="relative aspect-[16/10] w-full">
            <EventImageCarousel :images="event.images" rounded="rounded-none" />
            <span
                class="absolute top-2 left-2 rounded-full bg-background/85 px-2 py-0.5 text-xs font-medium capitalize shadow-sm backdrop-blur"
            >
                {{ event.type }}
            </span>
            <span
                v-if="countdown"
                class="absolute top-2 right-2 rounded-full bg-primary/90 px-2 py-0.5 text-xs font-medium text-primary-foreground shadow-sm"
            >
                {{ countdown }}
            </span>
        </div>

        <div class="flex flex-1 flex-col gap-2 p-4">
            <div class="flex items-start justify-between gap-2">
                <h3
                    class="line-clamp-2 leading-tight font-semibold transition-colors group-hover:text-primary"
                >
                    {{ event.title }}
                </h3>
                <StatusBadge :status="event.status" />
            </div>

            <p class="line-clamp-2 text-sm text-muted-foreground">
                {{ event.description }}
            </p>

            <div class="mt-auto flex flex-col gap-1.5 pt-2 text-sm">
                <div class="flex items-center gap-2 text-muted-foreground">
                    <CalendarDays class="size-4 shrink-0" />
                    <span
                        >{{ formatDate(event.starts_at) }} ·
                        {{ formatTime(event.starts_at) }}</span
                    >
                </div>
                <div class="flex items-center gap-2 text-muted-foreground">
                    <MapPin class="size-4 shrink-0" />
                    <span class="truncate">{{
                        event.location?.label ?? 'Location TBA'
                    }}</span>
                </div>
            </div>

            <div class="flex items-center justify-between border-t pt-3">
                <span class="text-sm font-semibold">{{ price || '—' }}</span>
                <span
                    v-if="event.attendees_count"
                    class="flex items-center gap-1 text-xs text-muted-foreground"
                >
                    <Users class="size-3.5" />
                    {{ event.attendees_count }} going
                </span>
            </div>
        </div>
    </Link>
</template>
