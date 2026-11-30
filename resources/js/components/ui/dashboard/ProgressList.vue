<script setup lang="ts">
// ProgressList: horizontal distribution list. docs/DESIGN.md §8.4.
// Bar track: h-2 rounded-full bg-surface-muted; fill: bg-primary (or semantic status solid).
// Sorted descending, max 6 rows (overflow aggregated into "Lainnya").

import { computed } from 'vue';
import EmptyState from '@/components/ui/EmptyState.vue';

export type ProgressTone = 'primary' | 'positive' | 'negative' | 'warning' | 'info';

export interface ProgressListItem {
    label: string;
    /** Percentage from 0 to 100 */
    percent: number;
    /** Optional formatted value shown on the right (defaults to `${Math.round(percent)}%`) */
    valueLabel?: string;
    tone?: ProgressTone;
}

interface Props {
    items: ProgressListItem[];
    maxRows?: number;
    otherLabel?: string;
    preserveOrder?: boolean;
    emptyTitle?: string;
    emptyDescription?: string;
}

const props = withDefaults(defineProps<Props>(), {
    maxRows: 6,
    otherLabel: 'Lainnya',
    preserveOrder: false,
    emptyTitle: 'Belum ada data',
    emptyDescription: 'Distribusi akan tampil di sini setelah data tersedia.',
});

const fillClasses: Record<ProgressTone, string> = {
    primary: 'bg-primary',
    positive: 'bg-positive-solid',
    negative: 'bg-negative-solid',
    warning: 'bg-warning-solid',
    info: 'bg-info-solid',
};

const displayItems = computed<ProgressListItem[]>(() => {
    const sorted = props.preserveOrder ? [...props.items] : [...props.items].sort((a, b) => b.percent - a.percent);
    const limit = Math.min(Math.max(1, props.maxRows), 6);

    if (sorted.length <= limit) {
        return sorted;
    }

    const head = sorted.slice(0, limit - 1);
    const tail = sorted.slice(limit - 1);
    const otherPercent = Math.min(100, Math.round(tail.reduce((sum, item) => sum + item.percent, 0) * 10) / 10);

    return [
        ...head,
        {
            label: props.otherLabel,
            percent: otherPercent,
            valueLabel: `${Math.round(otherPercent)}%`,
            tone: 'primary',
        },
    ];
});

function clampPercent(value: number): number {
    return Math.min(100, Math.max(0, value));
}
</script>

<template>
    <div class="w-full">
        <EmptyState
            v-if="displayItems.length === 0"
            :title="emptyTitle"
            :description="emptyDescription"
            illustration="search-empty"
            compact
        />

        <ul v-else class="space-y-3">
            <li
                v-for="item in displayItems"
                :key="item.label"
                class="grid grid-cols-[minmax(0,1fr)_minmax(5rem,1fr)_auto] items-center gap-3"
            >
                <span class="truncate text-sm text-content" :title="item.label">
                    {{ item.label }}
                </span>

                <div
                    class="h-2 w-full overflow-hidden rounded-full bg-surface-muted"
                    role="progressbar"
                    :aria-label="item.label"
                    :aria-valuenow="Math.round(clampPercent(item.percent))"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <div
                        :class="['h-full rounded-full transition-all', fillClasses[item.tone ?? 'primary']]"
                        :style="{ width: `${clampPercent(item.percent)}%` }"
                    />
                </div>

                <span class="text-right text-sm text-content-secondary tabular-nums">
                    {{ item.valueLabel ?? `${Math.round(clampPercent(item.percent))}%` }}
                </span>
            </li>
        </ul>
    </div>
</template>
