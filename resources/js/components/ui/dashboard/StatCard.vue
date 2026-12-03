<script setup lang="ts">
// StatCard: KPI summary card. docs/DESIGN.md §8.1.
// Horizontal layout inside Card (p-4 md:p-6, h-full):
// - Left: neutral 24 px icon inside a 48 px circle (h-12 w-12 rounded-full bg-surface-subtle border-stroke).
// - Right: KPI label, bold tabular-nums figure + optional unit + semantic delta Badge, and comparison line.
// Delta color follows meaning (tone), not arrow direction.

import { computed } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';

export interface StatDelta {
    value: string;
    direction?: 'up' | 'down' | 'none';
    /** Semantic meaning of the change. Defaults to positive for up, negative for down. */
    tone?: 'positive' | 'negative' | 'warning' | 'neutral';
}

interface Props {
    label: string;
    value?: string | number;
    unit?: string;
    comparison: string;
    delta?: StatDelta | null;
}

const props = withDefaults(defineProps<Props>(), {
    value: '',
    unit: undefined,
    delta: null,
});

const deltaColor = computed<'positive' | 'negative' | 'warning' | 'neutral'>(() => {
    if (!props.delta) {
        return 'neutral';
    }
    if (props.delta.tone) {
        return props.delta.tone;
    }
    return props.delta.direction === 'down' ? 'negative' : 'positive';
});
</script>

<template>
    <Card padding="app" class="flex h-full flex-col justify-center">
        <div class="flex items-start gap-4">
            <!-- Neutral icon circle (DESIGN.md §8.1) -->
            <div
                v-if="$slots.icon"
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-stroke bg-surface-subtle text-content"
                aria-hidden="true"
            >
                <slot name="icon" />
            </div>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-content-secondary">
                    {{ label }}
                </p>

                <div class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                    <slot name="value">
                        <span class="text-3xl font-bold text-content tabular-nums">
                            {{ value }}
                        </span>
                    </slot>
                    <span v-if="unit" class="text-lg font-medium text-content-secondary">
                        {{ unit }}
                    </span>
                    <Badge v-if="delta" :color="deltaColor">
                        <template v-if="delta.direction && delta.direction !== 'none'" #icon>
                            <svg
                                v-if="delta.direction === 'up'"
                                class="h-3.5 w-3.5"
                                viewBox="0 0 16 16"
                                fill="none"
                                stroke="currentColor"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8 12V4m0 0L4 8m4-4l4 4"
                                />
                            </svg>
                            <svg
                                v-else
                                class="h-3.5 w-3.5"
                                viewBox="0 0 16 16"
                                fill="none"
                                stroke="currentColor"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8 4v8m0 0l-4-4m4 4l4-4"
                                />
                            </svg>
                        </template>
                        {{ delta.value }}
                    </Badge>
                </div>

                <p class="mt-1 text-sm text-content-secondary">
                    {{ comparison }}
                </p>
            </div>
        </div>
    </Card>
</template>
