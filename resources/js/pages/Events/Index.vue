<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Loader2 } from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { ref } from 'vue';
import EventFilterBar from '@/components/events/EventFilterBar.vue';
import StatusBadge from '@/components/events/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useEventFeed } from '@/composables/useEventFeed';
import { formatDate, formatPrice, formatTime } from '@/lib/datetime';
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
    { rootMargin: '500px' },
);
</script>

<template>
    <Head title="Events" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 p-4 sm:p-6">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold">Events</h1>
                <p class="text-sm text-muted-foreground">
                    {{ meta.total.toLocaleString() }} events · compact view
                </p>
            </div>
            <div class="flex gap-2">
                <Button as-child variant="outline" size="sm">
                    <Link href="/events-visual-1">Gallery</Link>
                </Button>
                <Button as-child variant="outline" size="sm">
                    <Link href="/events-visual-2">Timeline</Link>
                </Button>
            </div>
        </div>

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
            Something went wrong loading events.
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Event</th>
                        <th class="px-4 py-2.5 font-medium">Category</th>
                        <th class="px-4 py-2.5 font-medium">Location</th>
                        <th class="px-4 py-2.5 font-medium">Date</th>
                        <th class="px-4 py-2.5 font-medium">Status</th>
                        <th class="px-4 py-2.5 text-right font-medium">
                            Price
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="event in items"
                        :key="event.id"
                        class="border-b transition-colors last:border-0 hover:bg-muted/40"
                    >
                        <td class="px-4 py-2.5">
                            <Link
                                :href="`/events/${event.id}`"
                                class="font-medium text-primary hover:underline"
                            >
                                {{ event.title }}
                            </Link>
                        </td>
                        <td class="px-4 py-2.5 capitalize">{{ event.type }}</td>
                        <td class="px-4 py-2.5">
                            {{ event.location?.label ?? '—' }}
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            {{ formatDate(event.starts_at) }} ·
                            {{ formatTime(event.starts_at) }}
                        </td>
                        <td class="px-4 py-2.5">
                            <StatusBadge :status="event.status" />
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            {{
                                formatPrice(event.price, event.currency) || '—'
                            }}
                        </td>
                    </tr>
                    <tr v-if="!loading && items.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-10 text-center text-muted-foreground"
                        >
                            No events found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div ref="sentinel" class="h-px"></div>

        <div
            v-if="loading"
            class="flex items-center justify-center gap-2 py-4 text-sm text-muted-foreground"
        >
            <Loader2 class="size-4 animate-spin" />
            Loading…
        </div>
        <p
            v-else-if="!hasMore && items.length"
            class="py-2 text-center text-sm text-muted-foreground"
        >
            End of results.
        </p>
    </div>
</template>
