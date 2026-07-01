<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { EventImage } from '@/types/events';

const props = withDefaults(
    defineProps<{
        images: EventImage[];
        rounded?: string;
        autoplay?: boolean;
    }>(),
    { rounded: 'rounded-xl', autoplay: false },
);

const current = ref(0);
let timer: ReturnType<typeof setInterval> | null = null;

function go(index: number): void {
    const count = props.images.length;
    current.value = (index + count) % count;
}

function next(): void {
    go(current.value + 1);
}

function prev(): void {
    go(current.value - 1);
}

onMounted(() => {
    if (props.autoplay && props.images.length > 1) {
        timer = setInterval(next, 5000);
    }
});

onBeforeUnmount(() => {
    if (timer) {
        clearInterval(timer);
    }
});
</script>

<template>
    <div
        :class="[
            'group/carousel relative h-full w-full overflow-hidden bg-muted',
            rounded,
        ]"
    >
        <img
            v-for="(image, index) in images"
            :key="image.url"
            :src="image.url"
            :alt="image.alt"
            loading="lazy"
            class="absolute inset-0 h-full w-full object-cover transition-opacity duration-500 ease-out"
            :class="index === current ? 'opacity-100' : 'opacity-0'"
        />

        <template v-if="images.length > 1">
            <button
                type="button"
                aria-label="Previous image"
                class="absolute top-1/2 left-2 -translate-y-1/2 rounded-full bg-background/70 p-1.5 text-foreground opacity-0 shadow-sm backdrop-blur transition group-hover/carousel:opacity-100 hover:bg-background focus-visible:opacity-100"
                @click.prevent.stop="prev"
            >
                <ChevronLeft class="size-4" />
            </button>
            <button
                type="button"
                aria-label="Next image"
                class="absolute top-1/2 right-2 -translate-y-1/2 rounded-full bg-background/70 p-1.5 text-foreground opacity-0 shadow-sm backdrop-blur transition group-hover/carousel:opacity-100 hover:bg-background focus-visible:opacity-100"
                @click.prevent.stop="next"
            >
                <ChevronRight class="size-4" />
            </button>

            <div
                class="absolute bottom-2 left-1/2 flex -translate-x-1/2 gap-1.5"
            >
                <button
                    v-for="(image, index) in images"
                    :key="`dot-${image.url}`"
                    type="button"
                    :aria-label="`Go to image ${index + 1}`"
                    class="size-1.5 rounded-full transition-all"
                    :class="
                        index === current
                            ? 'w-4 bg-white'
                            : 'bg-white/60 hover:bg-white/80'
                    "
                    @click.prevent.stop="go(index)"
                />
            </div>
        </template>
    </div>
</template>
