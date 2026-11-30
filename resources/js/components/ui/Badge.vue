<script setup lang="ts">
// Badge: status chip. docs/DESIGN.md §6.
// rounded-full border px-2.5 py-0.5 text-sm font-medium, colors from the status table (§2).
// Always contains visible text; the optional `icon` slot is placed before it and is decorative.

type Color = 'positive' | 'negative' | 'warning' | 'info' | 'demo' | 'neutral';

interface Props {
    color?: Color;
}

withDefaults(defineProps<Props>(), {
    color: 'neutral',
});

const colorClasses: Record<Color, string> = {
    positive: 'border-positive-border bg-positive-subtle text-positive',
    negative: 'border-negative-border bg-negative-subtle text-negative',
    warning: 'border-warning-border bg-warning-subtle text-warning',
    info: 'border-info-border bg-info-subtle text-info',
    demo: 'border-demo-border bg-demo-subtle text-demo',
    neutral: 'border-stroke bg-surface-muted text-content-secondary',
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-sm font-medium whitespace-nowrap',
            colorClasses[color],
        ]"
    >
        <slot name="icon" />
        <slot />
    </span>
</template>
