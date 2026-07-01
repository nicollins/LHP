<script setup lang="ts">
import { RotateCcw } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type { EventFilters, FilterOptions } from '@/types/events';

const filters = defineModel<EventFilters>('filters', { required: true });

defineProps<{
    options: FilterOptions;
    total?: number | null;
}>();

const emit = defineEmits<{ apply: []; reset: [] }>();

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs transition-colors outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const hasActiveFilters = computed(() => {
    const f = filters.value;

    return !!(f.type || f.city || f.status || f.from || f.to);
});

function titleCase(value: string): string {
    return value.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}
</script>

<template>
    <div
        class="rounded-xl border bg-card/60 p-3 shadow-sm backdrop-blur supports-[backdrop-filter]:bg-card/50"
    >
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="filter-from"
                    >From</label
                >
                <input
                    id="filter-from"
                    v-model="filters.from"
                    type="date"
                    :class="selectClass"
                    @change="emit('apply')"
                />
            </div>

            <div class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="filter-to"
                    >To</label
                >
                <input
                    id="filter-to"
                    v-model="filters.to"
                    type="date"
                    :class="selectClass"
                    @change="emit('apply')"
                />
            </div>

            <div class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="filter-city"
                    >Location</label
                >
                <select
                    id="filter-city"
                    v-model="filters.city"
                    :class="selectClass"
                    @change="emit('apply')"
                >
                    <option :value="null">All locations</option>
                    <option
                        v-for="city in options.cities"
                        :key="city.value"
                        :value="city.value"
                    >
                        {{ city.label }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="filter-type"
                    >Category</label
                >
                <select
                    id="filter-type"
                    v-model="filters.type"
                    :class="selectClass"
                    @change="emit('apply')"
                >
                    <option :value="null">All categories</option>
                    <option
                        v-for="type in options.types"
                        :key="type"
                        :value="type"
                    >
                        {{ titleCase(type) }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="filter-status"
                    >Status</label
                >
                <select
                    id="filter-status"
                    v-model="filters.status"
                    :class="selectClass"
                    @change="emit('apply')"
                >
                    <option :value="null">Any status</option>
                    <option
                        v-for="status in options.statuses"
                        :key="status"
                        :value="status"
                    >
                        {{ titleCase(status) }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col justify-end gap-1">
                <Button
                    type="button"
                    variant="outline"
                    :disabled="!hasActiveFilters"
                    class="h-9"
                    @click="emit('reset')"
                >
                    <RotateCcw class="size-4" />
                    Reset
                </Button>
            </div>
        </div>

        <p
            v-if="total !== null && total !== undefined"
            class="mt-3 text-xs text-muted-foreground"
        >
            {{ total.toLocaleString() }} event{{ total === 1 ? '' : 's' }} match
            your filters
        </p>
    </div>
</template>
