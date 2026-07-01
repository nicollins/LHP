<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    MapPin,
    TicketCheck,
    TrendingUp,
    Users,
} from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import { formatDate, relativeToNow } from '@/lib/datetime';
import type { EventListItem } from '@/types/events';

interface Metrics {
    total_events: number;
    upcoming_events: number;
    published_events: number;
    total_attendees: number;
    by_status: { key: string; count: number }[];
    by_type: { key: string; count: number }[];
    weekly_forecast: { label: string; count: number }[];
}

interface Registration {
    id: string;
    name: string;
    status: string;
    event_id: string;
    event_title: string;
    registered_at: string | null;
}

const props = defineProps<{
    metrics: Metrics;
    upcoming: EventListItem[];
    recentRegistrations: Registration[];
}>();

const ready = ref(false);
onMounted(() => requestAnimationFrame(() => (ready.value = true)));

const kpis = computed(() => [
    {
        label: 'Total events',
        value: props.metrics.total_events,
        icon: CalendarDays,
        tint: 'from-violet-500 to-fuchsia-500',
    },
    {
        label: 'Upcoming',
        value: props.metrics.upcoming_events,
        icon: CalendarClock,
        tint: 'from-blue-500 to-cyan-500',
    },
    {
        label: 'Published',
        value: props.metrics.published_events,
        icon: CheckCircle2,
        tint: 'from-emerald-500 to-lime-500',
    },
    {
        label: 'Attendees',
        value: props.metrics.total_attendees,
        icon: Users,
        tint: 'from-orange-500 to-amber-500',
    },
]);

const maxWeekly = computed(() =>
    Math.max(1, ...props.metrics.weekly_forecast.map((w) => w.count)),
);
const maxType = computed(() =>
    Math.max(1, ...props.metrics.by_type.map((t) => t.count)),
);

function titleCase(value: string): string {
    return value.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

const STATUS_COLORS: Record<string, string> = {
    published: '#10b981',
    sold_out: '#8b5cf6',
    draft: '#94a3b8',
    cancelled: '#f43f5e',
};

const statusTotal = computed(() =>
    props.metrics.by_status.reduce((sum, s) => sum + s.count, 0),
);

// Donut segments (circumference-based) for the status breakdown.
const CIRC = 2 * Math.PI * 42;
const donutSegments = computed(() => {
    let offset = 0;

    return props.metrics.by_status.map((s) => {
        const fraction = statusTotal.value ? s.count / statusTotal.value : 0;
        const segment = {
            key: s.key,
            color: STATUS_COLORS[s.key] ?? '#64748b',
            dash: fraction * CIRC,
            offset: -offset * CIRC,
        };
        offset += fraction;

        return segment;
    });
});

const TYPE_COLORS = [
    '#6366f1',
    '#0ea5e9',
    '#10b981',
    '#f59e0b',
    '#f43f5e',
    '#8b5cf6',
    '#14b8a6',
    '#ec4899',
];
</script>

<template>
    <Head title="Dashboard" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-5 p-4 sm:p-6">
        <header class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold tracking-tight">Overview</h1>
            <p class="text-sm text-muted-foreground">
                A live pulse of events and attendance across the platform.
            </p>
        </header>

        <!-- KPI cards -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div
                v-for="(kpi, i) in kpis"
                :key="kpi.label"
                class="animate-in rounded-2xl border bg-card p-4 shadow-sm fill-mode-both fade-in slide-in-from-bottom-2"
                :style="{ animationDelay: `${i * 60}ms` }"
            >
                <div class="flex items-center justify-between">
                    <span class="text-sm text-muted-foreground">{{
                        kpi.label
                    }}</span>
                    <span
                        :class="[
                            'flex size-9 items-center justify-center rounded-xl bg-gradient-to-br text-white',
                            kpi.tint,
                        ]"
                    >
                        <component :is="kpi.icon" class="size-5" />
                    </span>
                </div>
                <p class="mt-2 text-3xl font-bold tabular-nums">
                    {{ kpi.value.toLocaleString() }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Main column -->
            <div class="flex flex-col gap-4 lg:col-span-2">
                <!-- Weekly forecast -->
                <section class="rounded-2xl border bg-card p-5 shadow-sm">
                    <div class="mb-4 flex items-center gap-2">
                        <TrendingUp class="size-4 text-primary" />
                        <h2 class="font-semibold">Upcoming volume</h2>
                        <span class="text-xs text-muted-foreground"
                            >· next 8 weeks</span
                        >
                    </div>
                    <div class="flex h-40 items-end gap-2 sm:gap-3">
                        <div
                            v-for="week in metrics.weekly_forecast"
                            :key="week.label"
                            class="flex flex-1 flex-col items-center gap-2"
                        >
                            <div class="flex w-full flex-1 items-end">
                                <div
                                    class="w-full rounded-t-md bg-gradient-to-t from-violet-500 to-fuchsia-400 transition-[height] duration-700 ease-out"
                                    :style="{
                                        height: ready
                                            ? `${(week.count / maxWeekly) * 100}%`
                                            : '0%',
                                    }"
                                    :title="`${week.count} events`"
                                ></div>
                            </div>
                            <span
                                class="text-[10px] font-medium text-foreground tabular-nums"
                                >{{ week.count }}</span
                            >
                            <span class="text-[10px] text-muted-foreground">{{
                                week.label
                            }}</span>
                        </div>
                    </div>
                </section>

                <!-- Upcoming events -->
                <section class="rounded-2xl border bg-card p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-semibold">Next up</h2>
                        <Link
                            href="/events-visual-2"
                            class="text-xs text-primary hover:underline"
                            >View timeline</Link
                        >
                    </div>
                    <div v-if="upcoming.length" class="flex flex-col divide-y">
                        <Link
                            v-for="event in upcoming"
                            :key="event.id"
                            :href="`/events/${event.id}`"
                            class="group flex items-center gap-3 py-2.5 first:pt-0 last:pb-0"
                        >
                            <img
                                :src="event.images[0]?.url"
                                :alt="event.images[0]?.alt"
                                loading="lazy"
                                class="size-12 shrink-0 rounded-lg object-cover"
                            />
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate font-medium transition-colors group-hover:text-primary"
                                >
                                    {{ event.title }}
                                </p>
                                <div
                                    class="flex items-center gap-3 text-xs text-muted-foreground"
                                >
                                    <span class="flex items-center gap-1"
                                        ><CalendarDays class="size-3" />{{
                                            formatDate(event.starts_at)
                                        }}</span
                                    >
                                    <span
                                        class="flex items-center gap-1 truncate"
                                        ><MapPin class="size-3" />{{
                                            event.location?.city ?? 'TBA'
                                        }}</span
                                    >
                                </div>
                            </div>
                            <span
                                class="shrink-0 text-xs font-medium text-primary"
                                >{{ relativeToNow(event.starts_at) }}</span
                            >
                        </Link>
                    </div>
                    <p
                        v-else
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        No upcoming events.
                    </p>
                </section>
            </div>

            <!-- Side column -->
            <div class="flex flex-col gap-4">
                <!-- Status donut -->
                <section class="rounded-2xl border bg-card p-5 shadow-sm">
                    <h2 class="mb-4 font-semibold">By status</h2>
                    <div class="flex items-center gap-5">
                        <svg viewBox="0 0 100 100" class="size-28 -rotate-90">
                            <circle
                                cx="50"
                                cy="50"
                                r="42"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="12"
                                class="text-muted"
                            />
                            <circle
                                v-for="seg in donutSegments"
                                :key="seg.key"
                                cx="50"
                                cy="50"
                                r="42"
                                fill="none"
                                :stroke="seg.color"
                                stroke-width="12"
                                :stroke-dasharray="`${ready ? seg.dash : 0} ${CIRC}`"
                                :stroke-dashoffset="seg.offset"
                                class="transition-[stroke-dasharray] duration-700 ease-out"
                            />
                        </svg>
                        <ul class="flex flex-1 flex-col gap-1.5 text-sm">
                            <li
                                v-for="seg in metrics.by_status"
                                :key="seg.key"
                                class="flex items-center justify-between gap-2"
                            >
                                <span class="flex items-center gap-2">
                                    <span
                                        class="size-2.5 rounded-full"
                                        :style="{
                                            backgroundColor:
                                                STATUS_COLORS[seg.key] ??
                                                '#64748b',
                                        }"
                                    ></span>
                                    <span class="text-muted-foreground">{{
                                        titleCase(seg.key)
                                    }}</span>
                                </span>
                                <span class="font-medium tabular-nums">{{
                                    seg.count.toLocaleString()
                                }}</span>
                            </li>
                        </ul>
                    </div>
                </section>

                <!-- Category breakdown -->
                <section class="rounded-2xl border bg-card p-5 shadow-sm">
                    <h2 class="mb-4 font-semibold">By category</h2>
                    <ul class="flex flex-col gap-2.5">
                        <li
                            v-for="(type, i) in metrics.by_type"
                            :key="type.key"
                            class="flex flex-col gap-1"
                        >
                            <div
                                class="flex items-center justify-between text-xs"
                            >
                                <span class="capitalize">{{ type.key }}</span>
                                <span
                                    class="text-muted-foreground tabular-nums"
                                    >{{ type.count.toLocaleString() }}</span
                                >
                            </div>
                            <div
                                class="h-2 overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    class="h-full rounded-full transition-[width] duration-700 ease-out"
                                    :style="{
                                        width: ready
                                            ? `${(type.count / maxType) * 100}%`
                                            : '0%',
                                        backgroundColor:
                                            TYPE_COLORS[i % TYPE_COLORS.length],
                                    }"
                                ></div>
                            </div>
                        </li>
                    </ul>
                </section>

                <!-- Recent registrations -->
                <section class="rounded-2xl border bg-card p-5 shadow-sm">
                    <div class="mb-4 flex items-center gap-2">
                        <TicketCheck class="size-4 text-primary" />
                        <h2 class="font-semibold">Recent sign-ups</h2>
                    </div>
                    <ul
                        v-if="recentRegistrations.length"
                        class="flex flex-col gap-3"
                    >
                        <li
                            v-for="reg in recentRegistrations"
                            :key="reg.id"
                            class="flex items-center gap-3"
                        >
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                            >
                                {{ reg.name.charAt(0).toUpperCase() }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ reg.name }}
                                </p>
                                <Link
                                    :href="`/events/${reg.event_id}`"
                                    class="truncate text-xs text-muted-foreground hover:text-primary hover:underline"
                                >
                                    {{ reg.event_title }}
                                </Link>
                            </div>
                            <span
                                class="shrink-0 text-xs text-muted-foreground"
                                >{{ relativeToNow(reg.registered_at) }}</span
                            >
                        </li>
                    </ul>
                    <p
                        v-else
                        class="py-4 text-center text-sm text-muted-foreground"
                    >
                        No sign-ups yet.
                    </p>
                </section>
            </div>
        </div>
    </div>
</template>
