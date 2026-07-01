<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarClock, Clock, Loader2, MapPin } from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { computed, ref } from 'vue';
import EventFilterBar from '@/components/events/EventFilterBar.vue';
import StatusBadge from '@/components/events/StatusBadge.vue';
import { useEventFeed } from '@/composables/useEventFeed';
import { dayKey, dayParts, formatPrice, formatTime } from '@/lib/datetime';
import type {
    EventFilters,
    EventListItem,
    FeedPage,
    FilterOptions,
} from '@/types/events';

const props = defineProps<{
    filters: EventFilters;
    options: FilterOptions;
    initial: FeedPage;
}>();

const {
    items,
    meta,
    filters,
    loading,
    failed,
    hasMore,
    loadMore,
    applyFilters,
    resetFilters,
} = useEventFeed(props.initial, props.filters);

interface TimelineGroup {
    key: string;
    parts: ReturnType<typeof dayParts>;
    events: EventListItem[];
}

// Items arrive in chronological order, so grouping by local day preserves order.
const groups = computed<TimelineGroup[]>(() => {
    const map = new Map<string, TimelineGroup>();

    for (const event of items.value) {
        const key = dayKey(event.starts_at);

        if (!map.has(key)) {
            map.set(key, { key, parts: dayParts(event.starts_at), events: [] });
        }

        map.get(key)!.events.push(event);
    }

    return [...map.values()];
});

const sentinel = ref<HTMLElement | null>(null);
useIntersectionObserver(
    sentinel,
    ([entry]) => {
        if (entry?.isIntersecting) {
            loadMore();
        }
    },
    { rootMargin: '600px' },
);
</script>

<template>
    <Head title="Event Visuals 2" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 sm:p-6">
        <header
            class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-slate-900 via-blue-800 to-cyan-600 p-6 text-white shadow-lg sm:p-8"
        >
            <div class="relative z-10 flex items-center gap-3">
                <div class="rounded-xl bg-white/15 p-2 backdrop-blur">
                    <CalendarClock class="size-6" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                        Events Timeline
                    </h1>
                    <p class="text-sm text-white/80">
                        Everything coming up, laid out day by day.
                    </p>
                </div>
            </div>
            <div
                class="absolute -top-12 right-10 size-48 rounded-full bg-cyan-400/20 blur-3xl"
            ></div>
        </header>

        <EventFilterBar
            v-model:filters="filters"
            :options="options"
            :total="meta.total"
            @apply="applyFilters"
            @reset="resetFilters"
        />

        <div
            v-if="failed"
            class="rounded-lg border border-destructive/40 bg-destructive/10 p-4 text-sm text-destructive"
        >
            Something went wrong loading events. Please adjust your filters and
            try again.
        </div>

        <div v-if="groups.length" class="flex flex-col">
            <section
                v-for="group in groups"
                :key="group.key"
                class="flex gap-4 sm:gap-6"
            >
                <div class="flex w-14 shrink-0 flex-col items-center sm:w-20">
                    <div
                        class="flex w-full flex-col items-center rounded-xl border bg-card py-2 text-center shadow-sm"
                    >
                        <span
                            class="text-xs font-medium text-muted-foreground"
                            >{{ group.parts.month }}</span
                        >
                        <span
                            class="text-xl leading-none font-bold sm:text-2xl"
                            >{{ group.parts.day }}</span
                        >
                        <span class="text-[10px] text-muted-foreground">{{
                            group.parts.weekday.slice(0, 3)
                        }}</span>
                    </div>
                    <div class="my-1 w-px flex-1 bg-border"></div>
                </div>

                <div class="flex flex-1 flex-col gap-3 pb-6">
                    <Link
                        v-for="event in group.events"
                        :key="event.id"
                        :href="`/events/${event.id}`"
                        class="group flex animate-in gap-3 rounded-xl border bg-card p-3 shadow-sm transition-all duration-300 fill-mode-both fade-in slide-in-from-left-2 hover:-translate-y-0.5 hover:shadow-md focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none sm:gap-4"
                    >
                        <img
                            :src="event.images[0]?.url"
                            :alt="event.images[0]?.alt"
                            loading="lazy"
                            class="size-16 shrink-0 rounded-lg object-cover sm:size-20"
                        />
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex items-start justify-between gap-2">
                                <h3
                                    class="truncate font-semibold transition-colors group-hover:text-primary"
                                >
                                    {{ event.title }}
                                </h3>
                                <StatusBadge :status="event.status" />
                            </div>
                            <div
                                class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground"
                            >
                                <span class="flex items-center gap-1">
                                    <Clock class="size-3.5" />
                                    {{ formatTime(event.starts_at) }}
                                </span>
                                <span class="flex items-center gap-1 truncate">
                                    <MapPin class="size-3.5" />
                                    {{
                                        event.location?.label ?? 'Location TBA'
                                    }}
                                </span>
                            </div>
                            <div class="mt-0.5 flex items-center gap-2 text-xs">
                                <span
                                    class="rounded-full bg-muted px-2 py-0.5 capitalize"
                                    >{{ event.type }}</span
                                >
                                <span
                                    v-if="
                                        formatPrice(event.price, event.currency)
                                    "
                                    class="font-medium text-foreground"
                                >
                                    {{
                                        formatPrice(event.price, event.currency)
                                    }}
                                </span>
                            </div>
                        </div>
                    </Link>
                </div>
            </section>
        </div>

        <div
            v-else-if="!loading"
            class="rounded-xl border border-dashed p-12 text-center text-muted-foreground"
        >
            <p class="text-lg font-medium">No events match your filters</p>
            <p class="mt-1 text-sm">
                Try widening the date range or clearing the location filter.
            </p>
        </div>

        <div ref="sentinel" class="h-px"></div>

        <div
            v-if="loading"
            class="flex items-center justify-center gap-2 py-6 text-sm text-muted-foreground"
        >
            <Loader2 class="size-4 animate-spin" />
            Loading events…
        </div>

        <p
            v-else-if="!hasMore && items.length"
            class="py-4 text-center text-sm text-muted-foreground"
        >
            You've reached the end — {{ meta.total.toLocaleString() }} events
            shown.
        </p>
    </div>
</template>
