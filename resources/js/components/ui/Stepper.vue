<script setup lang="ts">
// Stepper: multi-step progress indicator for citizen workflows (Cek Spek). docs/DESIGN.md §6 & §9.4.
// Displays "Langkah X dari Y" + step title, with segmented progress bars (rounded-full, no shadow).

interface Props {
    current: number;
    total: number;
    title: string;
}

defineProps<Props>();
</script>

<template>
    <div class="space-y-2 rounded-lg border border-stroke bg-surface-subtle p-4" role="status">
        <div class="flex items-baseline justify-between gap-2">
            <p class="text-sm font-medium text-content-secondary">Langkah {{ current }} dari {{ total }}</p>
            <p class="text-sm font-semibold text-content">{{ title }}</p>
        </div>

        <div
            class="grid gap-1.5"
            :style="{ gridTemplateColumns: `repeat(${total}, minmax(0, 1fr))` }"
            aria-hidden="true"
        >
            <span
                v-for="idx in total"
                :key="idx"
                :class="[
                    'h-2 rounded-full transition-colors',
                    idx < current ? 'bg-positive-solid' : idx === current ? 'bg-primary' : 'bg-surface-muted',
                ]"
            />
        </div>
    </div>
</template>
