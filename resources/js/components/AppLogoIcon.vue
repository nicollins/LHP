<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 134 89"
        :class="className"
        v-bind="$attrs"
    >
        <defs>
            <linearGradient
                id="lhp-mark-a"
                gradientUnits="userSpaceOnUse"
                x1="103.5903"
                y1="13.1324"
                x2="64.2186"
                y2="66.595"
                gradientTransform="matrix(1 0 -6.426497e-02 -1 17.9969 87.214)"
            >
                <stop offset="0" stop-color="#33A3DC" />
                <stop offset="0.2711" stop-color="#35A6DE" />
                <stop offset="0.5632" stop-color="#39AEE4" />
                <stop offset="0.8641" stop-color="#41BDED" />
                <stop offset="1" stop-color="#44C8F5" />
            </linearGradient>
            <linearGradient
                id="lhp-mark-b"
                gradientUnits="userSpaceOnUse"
                x1="33.5874"
                y1="70.0357"
                x2="67.5363"
                y2="22.9317"
                gradientTransform="matrix(1 0 -6.426497e-02 -1 17.9969 87.214)"
            >
                <stop offset="0" stop-color="#FAA61A" />
                <stop offset="0.0324" stop-color="#FAA31B" />
                <stop offset="0.2933" stop-color="#F78D1E" />
                <stop offset="0.5465" stop-color="#F47D20" />
                <stop offset="0.7868" stop-color="#F37321" />
                <stop offset="1" stop-color="#F37021" />
            </linearGradient>
            <linearGradient
                id="lhp-mark-c"
                gradientUnits="userSpaceOnUse"
                x1="2.5548"
                y1="48.0226"
                x2="42.8265"
                y2="18.8898"
                gradientTransform="matrix(1 0 -6.426497e-02 -1 17.9969 87.214)"
            >
                <stop offset="0" stop-color="#BCD85F" />
                <stop offset="1" stop-color="#40BA8D" />
            </linearGradient>
        </defs>
        <path
            fill="url(#lhp-mark-a)"
            d="M133,74c-6.1-17.1-10.7-34.8-13.7-53.1l0,0C103.8,16.6,86,7.6,73.2,1.1c2.1,29.7,7.9,58.7,17.1,86.4C90.4,87.5,133,74,133,74z"
        />
        <path
            fill="url(#lhp-mark-b)"
            d="M71.8,23.1c-16.3-3.5-31.9-8.9-46.6-14.5l0,0C42,37.2,64.4,67.9,86.6,87.4l0,0C80.7,68.4,74.4,42.7,71.8,23.1z"
        />
        <path
            fill="url(#lhp-mark-c)"
            d="M42.6,42.8c-14-2-26.1-4.5-41.8-8.6l0,0C19.2,54,44.7,77.6,82.6,88.1l0,0C63.1,69.6,48.4,52.7,42.6,42.8L42.6,42.8z"
        />
    </svg>
</template>
