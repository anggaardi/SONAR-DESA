<script setup lang="ts" generic="T extends { id: number | string }">
// ReviewTable: paginated row-by-row human review table. docs/DESIGN.md §8.8 & §8.9.
// - Progress header ("x dari y baris sudah diperiksa" + h-2 bar).
// - Single-row segmented filter bar + right-aligned toolbar action slot.
// - 25 rows per page with pagination ("Menampilkan 1-25 dari 150").
// - Desktop: clean 1-line rows (h-16), bg-warning-subtle for needs-check rows, NO colored box inside cells.
// - Clicking "Periksa" opens a single full-width 2-column panel directly beneath the row (focus moves into panel).
// - Mobile (< md): each row becomes a stacked card with the action panel directly below, zero horizontal scroll.

import { computed, nextTick, ref, watch } from 'vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import { auditReview } from '@/lib/labels';

export interface ReviewFilterOption {
    id: string;
    label: string;
    count: number;
}

export interface ReviewTableColumn {
    key: string;
    label: string;
    align?: 'left' | 'right';
    widthClass?: string;
}

interface Props {
    rows: T[];
    columns: ReviewTableColumn[];
    caption: string;
    filters: ReviewFilterOption[];
    activeFilter: string;
    pageSize?: number;
    checkedCount?: number;
    totalCheckableCount?: number;
    openRowId?: number | string | null;
    isHighlighted?: (row: T) => boolean;
    emptyTitle?: string;
    emptyDescription?: string;
    emptyIllustration?: 'plang-empty' | 'search-empty' | 'bpd-empty';
}

const props = withDefaults(defineProps<Props>(), {
    pageSize: 25,
    checkedCount: 0,
    totalCheckableCount: 0,
    openRowId: null,
    isHighlighted: () => false,
    emptyTitle: auditReview.empty.filteredTitle,
    emptyDescription: auditReview.empty.filteredDescription,
    emptyIllustration: 'search-empty',
});

const emit = defineEmits<{
    'update:activeFilter': [filterId: string];
    'update:openRowId': [rowId: number | string | null];
}>();

const currentPage = ref(1);

const totalPages = computed(() => Math.max(1, Math.ceil(props.rows.length / props.pageSize)));

watch(
    () => [props.activeFilter, props.rows.length],
    () => {
        if (currentPage.value > totalPages.value) {
            currentPage.value = 1;
        }
    },
);

watch(
    () => props.activeFilter,
    () => {
        currentPage.value = 1;
    },
);

// When openRowId changes programmatically (e.g. auto-advance to next needs-check row),
// switch to the page containing that row and move focus to the opened panel (§12).
watch(
    () => props.openRowId,
    async (newId) => {
        if (newId === null) {
            return;
        }
        const idx = props.rows.findIndex((r) => r.id === newId);
        if (idx >= 0) {
            const targetPage = Math.floor(idx / props.pageSize) + 1;
            if (currentPage.value !== targetPage) {
                currentPage.value = targetPage;
            }
        }
        await nextTick();
        const panelEl = document.getElementById(`review-panel-${String(newId)}`);
        panelEl?.focus({ preventScroll: false });
    },
);

const paginatedRows = computed(() => {
    const start = (currentPage.value - 1) * props.pageSize;
    return props.rows.slice(start, start + props.pageSize);
});

const pageRangeStart = computed(() => (props.rows.length === 0 ? 0 : (currentPage.value - 1) * props.pageSize + 1));
const pageRangeEnd = computed(() => Math.min(currentPage.value * props.pageSize, props.rows.length));

const progressPercent = computed(() => {
    if (props.totalCheckableCount <= 0) {
        return 100;
    }
    return Math.min(100, Math.max(0, Math.round((props.checkedCount / props.totalCheckableCount) * 100)));
});

function toggleRow(rowId: number | string): void {
    emit('update:openRowId', props.openRowId === rowId ? null : rowId);
}
</script>

<template>
    <Card padding="app" class="flex flex-col gap-4">
        <!-- Progress bar above table (§8.8) -->
        <div v-if="totalCheckableCount > 0" class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <span class="font-medium text-content">
                    {{ auditReview.progress.label(checkedCount, totalCheckableCount) }}
                </span>
                <span class="text-content-secondary tabular-nums">{{ progressPercent }}%</span>
            </div>
            <div
                class="h-2 w-full overflow-hidden rounded-full bg-surface-muted"
                role="progressbar"
                :aria-valuenow="progressPercent"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="auditReview.progress.label(checkedCount, totalCheckableCount)"
            >
                <div
                    class="h-full rounded-full bg-primary transition-colors"
                    :style="{ width: `${progressPercent}%` }"
                />
            </div>
        </div>

        <!-- Toolbar: single-row segmented filter + right action slot (§8.8) -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div
                class="inline-flex max-w-full flex-wrap items-center rounded-md border border-stroke bg-surface p-0.5"
                role="tablist"
                aria-label="Filter baris rincian RAB"
            >
                <button
                    v-for="filter in filters"
                    :key="filter.id"
                    type="button"
                    role="tab"
                    :aria-selected="activeFilter === filter.id"
                    :class="[
                        'inline-flex h-8 items-center rounded-sm px-2.5 text-sm font-medium whitespace-nowrap transition-colors',
                        activeFilter === filter.id
                            ? 'bg-primary-subtle text-primary'
                            : 'text-content-secondary hover:bg-surface-muted hover:text-content',
                    ]"
                    @click="emit('update:activeFilter', filter.id)"
                >
                    <span class="tabular-nums">{{ filter.label }} ({{ filter.count }})</span>
                </button>
            </div>

            <div v-if="$slots.toolbarAction" class="flex shrink-0 items-center gap-2">
                <slot name="toolbarAction" />
            </div>
        </div>

        <!-- Empty State -->
        <EmptyState
            v-if="rows.length === 0"
            :title="emptyTitle"
            :description="emptyDescription"
            :illustration="emptyIllustration"
            compact
        >
            <slot name="emptyAction" />
        </EmptyState>

        <template v-else>
            <!-- Desktop ReviewTable (md+) -->
            <div class="hidden overflow-hidden rounded-lg border border-stroke bg-surface md:block">
                <table class="w-full border-collapse text-left text-sm">
                    <caption class="sr-only">
                        {{
                            caption
                        }}
                    </caption>
                    <thead class="border-b border-stroke bg-surface-subtle text-sm font-medium text-content-secondary">
                        <tr>
                            <th
                                v-for="col in columns"
                                :key="col.key"
                                scope="col"
                                :class="[
                                    'px-3 py-3 whitespace-nowrap',
                                    col.align === 'right' ? 'text-right' : 'text-left',
                                    col.widthClass,
                                ]"
                            >
                                {{ col.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stroke">
                        <template v-for="row in paginatedRows" :key="row.id">
                            <tr
                                :class="[
                                    'min-h-16 transition-colors',
                                    isHighlighted(row) ? 'bg-warning-subtle' : 'bg-surface hover:bg-surface-muted/50',
                                ]"
                            >
                                <slot
                                    name="row"
                                    :row="row"
                                    :is-open="openRowId === row.id"
                                    :toggle="() => toggleRow(row.id)"
                                />
                            </tr>

                            <!-- Single expanded full-width panel directly beneath the row -->
                            <tr v-if="openRowId === row.id" class="bg-surface-subtle">
                                <td :colspan="columns.length" class="p-5">
                                    <div :id="`review-panel-${String(row.id)}`" tabindex="-1" class="outline-none">
                                        <slot name="panel" :row="row" :close="() => emit('update:openRowId', null)" />
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card List (< md, no horizontal scroll) -->
            <div class="flex flex-col gap-3 md:hidden">
                <div
                    v-for="row in paginatedRows"
                    :key="row.id"
                    :class="[
                        'overflow-hidden rounded-lg border border-stroke',
                        isHighlighted(row) ? 'bg-warning-subtle' : 'bg-surface',
                    ]"
                >
                    <div class="p-4">
                        <slot
                            name="mobileCard"
                            :row="row"
                            :is-open="openRowId === row.id"
                            :toggle="() => toggleRow(row.id)"
                        />
                    </div>

                    <div
                        v-if="openRowId === row.id"
                        :id="`review-panel-${String(row.id)}`"
                        tabindex="-1"
                        class="border-t border-stroke bg-surface-subtle p-4 outline-none"
                    >
                        <slot name="panel" :row="row" :close="() => emit('update:openRowId', null)" />
                    </div>
                </div>
            </div>

            <!-- Pagination Footer -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stroke pt-3 text-sm">
                <span class="text-content-secondary tabular-nums">
                    {{ auditReview.pagination.showing(pageRangeStart, pageRangeEnd, rows.length) }}
                </span>

                <div v-if="totalPages > 1" class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        :disabled="currentPage <= 1"
                        @click="currentPage -= 1"
                    >
                        {{ auditReview.pagination.previous }}
                    </Button>
                    <span class="px-1 text-sm text-content-secondary tabular-nums">
                        {{ currentPage }} / {{ totalPages }}
                    </span>
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        :disabled="currentPage >= totalPages"
                        @click="currentPage += 1"
                    >
                        {{ auditReview.pagination.next }}
                    </Button>
                </div>
            </div>
        </template>
    </Card>
</template>
