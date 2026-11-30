<script setup lang="ts">
// CardHeader: uniform header for all dashboard cards. docs/DESIGN.md §8.2.
// Left: title (text-base font-semibold) + optional subtitle (text-sm text-content-secondary).
// Right: optional segmented filter, "Lihat semua" secondary button (h-8 text-sm), and 32 px action menu button.

import Button from '@/components/ui/Button.vue';

export interface CardSegment {
    value: string;
    label: string;
}

interface Props {
    title: string;
    subtitle?: string;
    segments?: CardSegment[];
    activeSegment?: string;
    viewAllHref?: string;
    viewAllLabel?: string;
    showActionMenu?: boolean;
    actionMenuLabel?: string;
}

withDefaults(defineProps<Props>(), {
    subtitle: undefined,
    segments: () => [],
    activeSegment: undefined,
    viewAllHref: undefined,
    viewAllLabel: 'Lihat semua',
    showActionMenu: false,
    actionMenuLabel: 'Aksi lainnya',
});

const emit = defineEmits<{
    'update:activeSegment': [value: string];
    actionClick: [];
}>();
</script>

<template>
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="truncate text-base font-semibold text-content">
                {{ title }}
            </h2>
            <p v-if="subtitle" class="mt-0.5 text-sm text-content-secondary">
                {{ subtitle }}
            </p>
        </div>

        <div
            v-if="segments.length || viewAllHref || showActionMenu || $slots.controls"
            class="flex shrink-0 flex-wrap items-center gap-2"
        >
            <!-- Segmented control (DESIGN.md §8.2: active bg-primary-subtle text-primary) -->
            <div
                v-if="segments.length"
                class="inline-flex rounded-md border border-stroke bg-surface p-0.5"
                role="group"
                :aria-label="title"
            >
                <button
                    v-for="seg in segments"
                    :key="seg.value"
                    type="button"
                    :aria-pressed="activeSegment === seg.value"
                    :class="[
                        'rounded-sm px-2.5 py-1 text-sm font-medium transition-colors',
                        activeSegment === seg.value
                            ? 'bg-primary-subtle text-primary'
                            : 'text-content-secondary hover:bg-surface-muted hover:text-content',
                    ]"
                    @click="emit('update:activeSegment', seg.value)"
                >
                    {{ seg.label }}
                </button>
            </div>

            <slot name="controls" />

            <Button v-if="viewAllHref" :href="viewAllHref" variant="secondary" size="sm">
                {{ viewAllLabel }}
            </Button>

            <button
                v-if="showActionMenu"
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-md text-content-secondary transition-colors hover:bg-surface-muted hover:text-content"
                :aria-label="actionMenuLabel"
                @click="emit('actionClick')"
            >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <circle cx="10" cy="4" r="1.5" />
                    <circle cx="10" cy="10" r="1.5" />
                    <circle cx="10" cy="16" r="1.5" />
                </svg>
            </button>
        </div>
    </div>
</template>
