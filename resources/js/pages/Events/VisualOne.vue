<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { LayoutGrid, Loader2 } from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { ref } from 'vue';
import EventCard from '@/components/events/EventCard.vue';
import EventFilterBar from '@/components/events/EventFilterBar.vue';
import { useEventFeed } from '@/composables/useEventFeed';
import type { EventFilters, FeedPage, FilterOptions } from '@/types/events';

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
    isEmpty,
    loadMore,
    applyFilters,
    resetFilters,
} = useEventFeed(props.initial, props.filters);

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
    <Head title="Event Visuals 1" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
        <header
            class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-violet-600 via-fuchsia-600 to-orange-500 p-6 text-white shadow-lg sm:p-8"
        >
            <div class="relative z-10 flex items-center gap-3">
                <div class="rounded-xl bg-white/15 p-2 backdrop-blur">
                    <LayoutGrid class="size-6" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                        Discover Events
                    </h1>
                    <p class="text-sm text-white/80">
                        A visual gallery of what's coming up around the world.
                    </p>
                </div>
            </div>
            <div
                class="absolute -top-10 -right-10 size-48 rounded-full bg-white/10 blur-2xl"
            ></div>
            <div
                class="absolute -bottom-16 left-1/3 size-56 rounded-full bg-white/10 blur-3xl"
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

        <div
            v-if="items.length"
            class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <div
                v-for="(event, index) in items"
                :key="event.id"
                class="animate-in duration-500 fill-mode-both fade-in slide-in-from-bottom-2"
                :style="{ animationDelay: `${Math.min(index % 12, 8) * 40}ms` }"
            >
                <EventCard :event="event" />
            </div>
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
            v-else-if="!hasMore && items.length && !isEmpty"
            class="py-4 text-center text-sm text-muted-foreground"
        >
            You've reached the end — {{ meta.total.toLocaleString() }} events
            shown.
        </p>
    </div>
</template>
