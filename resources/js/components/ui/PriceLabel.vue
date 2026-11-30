<script setup lang="ts">
// PriceLabel: Badge variant for price-check results. docs/DESIGN.md §6 and §2 (status mapping).
// Always shows text + color + icon (PRD 6.1: status never color alone).
// Values mirror the backend PriceLabel enum: within_standard | above_standard | needs_check | no_reference.
// no_reference is neutral, never green (PRD D8).

import { computed } from 'vue';
import Badge from './Badge.vue';

type Label = 'within_standard' | 'above_standard' | 'needs_check' | 'no_reference';

interface Props {
    label: Label;
    percentAbove?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
    percentAbove: null,
});

type Config = {
    color: 'positive' | 'negative' | 'warning' | 'neutral';
    text: string;
    icon: 'check' | 'up' | 'question' | 'minus';
};

const configs: Record<Label, Config> = {
    within_standard: { color: 'positive', text: 'Sesuai', icon: 'check' },
    above_standard: { color: 'negative', text: 'Di atas standar', icon: 'up' },
    needs_check: { color: 'warning', text: 'Perlu dicek', icon: 'question' },
    no_reference: { color: 'neutral', text: 'Tanpa acuan', icon: 'minus' },
};

const config = computed(() => configs[props.label]);

const text = computed(() =>
    props.label === 'above_standard' && props.percentAbove
        ? `${config.value.text} ${props.percentAbove}`
        : config.value.text,
);
</script>

<template>
    <Badge :color="config.color">
        <template #icon>
            <svg
                v-if="config.icon === 'check'"
                class="h-3.5 w-3.5"
                viewBox="0 0 16 16"
                fill="none"
                stroke="currentColor"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l3.5 3.5L13 4" />
            </svg>
            <svg
                v-else-if="config.icon === 'up'"
                class="h-3.5 w-3.5"
                viewBox="0 0 16 16"
                fill="none"
                stroke="currentColor"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12V4m0 0L4 8m4-4l4 4" />
            </svg>
            <svg
                v-else-if="config.icon === 'question'"
                class="h-3.5 w-3.5"
                viewBox="0 0 16 16"
                fill="none"
                stroke="currentColor"
                aria-hidden="true"
            >
                <circle cx="8" cy="8" r="6" stroke-width="1.5" />
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    d="M6.5 6a1.5 1.5 0 013 .6c0 1-1.5 1.4-1.5 2.4M8 11.5h.01"
                />
            </svg>
            <svg v-else class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-width="2" d="M4 8h8" />
            </svg>
        </template>
        {{ text }}
    </Badge>
</template>
