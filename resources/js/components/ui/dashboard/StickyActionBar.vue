<script setup lang="ts">
// StickyActionBar: bottom sticky summary & primary action bar. docs/DESIGN.md §8.10.
// - sticky bottom-0, border-t border-stroke bg-surface, no shadow.
// - Parent page should include pb-24 so the last content row is never covered.
// - Disabled reason is rendered neutrally (text-sm text-content-secondary) with an info icon, never red.
// - On mobile: two rows (summary on top, full-width primary action below).

interface Props {
    summaryLabel: string;
    summaryValue: string;
    summaryMeta?: string;
    disabledReason?: string | null;
    statusNotice?: string | null;
    statusTone?: 'neutral' | 'positive';
}

withDefaults(defineProps<Props>(), {
    summaryMeta: undefined,
    disabledReason: null,
    statusNotice: null,
    statusTone: 'neutral',
});
</script>

<template>
    <div
        class="sticky bottom-0 z-20 -mx-4 border-t border-stroke bg-surface px-4 py-4 sm:-mx-6 sm:px-6"
        role="region"
        aria-label="Ringkasan dan tindakan utama"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-6">
            <!-- Left: summary -->
            <div class="min-w-0">
                <p class="text-sm text-content-secondary">{{ summaryLabel }}</p>
                <div class="flex flex-wrap items-baseline gap-2">
                    <span class="text-xl font-bold text-content tabular-nums">{{ summaryValue }}</span>
                    <span v-if="summaryMeta" class="text-sm text-content-secondary tabular-nums">
                        {{ summaryMeta }}
                    </span>
                </div>
            </div>

            <!-- Right: neutral reason + single primary action -->
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
                <p v-if="disabledReason" class="flex items-center gap-1.5 text-sm text-content-secondary" role="status">
                    <svg
                        class="h-4 w-4 shrink-0 text-content-secondary"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.75"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M13 16h-1v-4h-1m1-4h.01M12 21a9 9 0 110-18 9 9 0 010 18z"
                        />
                    </svg>
                    <span>{{ disabledReason }}</span>
                </p>

                <p
                    v-else-if="statusNotice"
                    :class="[
                        'text-sm',
                        statusTone === 'positive' ? 'font-medium text-positive' : 'text-content-secondary',
                    ]"
                >
                    {{ statusNotice }}
                </p>

                <div class="flex w-full shrink-0 sm:w-auto [&>*]:w-full sm:[&>*]:w-auto">
                    <slot name="action" />
                </div>
            </div>
        </div>
    </div>
</template>
