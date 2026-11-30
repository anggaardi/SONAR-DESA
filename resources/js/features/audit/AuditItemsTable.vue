<script setup lang="ts">
// AuditItemsTable: RAB line-item review powered by ReviewTable.
// docs/DESIGN.md §§8.8, 8.9, 9.5, 12.
// - 25 rows/page, single-row segmented filter, progress bar above table.
// - Closed rows: 1 line (h-16), bg-warning-subtle for needs-check, no yellow box inside cells.
// - Expanded panel: only 1 open at a time, 2 columns (plain-language problem | action choices).
// - Destructive "Hapus baris" uses ghost-danger + Dialog confirmation.

import { computed, ref, watch } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import ReviewTable, {
    type ReviewFilterOption,
    type ReviewTableColumn,
} from '@/components/ui/dashboard/ReviewTable.vue';
import Dialog from '@/components/ui/Dialog.vue';
import PriceLabel from '@/components/ui/PriceLabel.vue';
import { formatNumber, formatPercentAbove, formatRupiah } from '@/lib/format';
import { auditReview } from '@/lib/labels';
import type { AuditItemData, AuditItemFormPayload, AuditSummary, PriceStandardItem } from '@/types/audit';

type FilterTab = 'all' | 'needs_check' | 'above_standard' | 'within_standard' | 'no_reference';

interface Props {
    items: AuditItemData[];
    summary: AuditSummary;
    priceStandards: PriceStandardItem[];
    isEditable: boolean;
    isAddModalOpen: boolean;
    isSubmittingAdd: boolean;
    isSubmittingEdit: boolean;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    confirmItem: [item: AuditItemData];
    deleteItem: [item: AuditItemData];
    submitAdd: [payload: AuditItemFormPayload];
    submitEdit: [itemId: number, payload: AuditItemFormPayload];
    openWizard: [];
    'update:isAddModalOpen': [open: boolean];
}>();

const activeTab = ref<FilterTab>(props.summary.needs_check_count > 0 ? 'needs_check' : 'all');
const openRowId = ref<number | string | null>(null);
const confirmedInSessionIds = ref<Set<number>>(new Set());

// Progress tracking: total rows that need or needed review vs already checked.
const initialNeedsCheckTotal = ref(
    Math.max(props.summary.needs_check_count, props.items.filter((i) => i.is_yellow || i.corrected).length),
);

watch(
    () => props.items,
    (newItems) => {
        const currentFlagged = newItems.filter((i) => i.is_yellow || i.corrected).length;
        if (currentFlagged > initialNeedsCheckTotal.value) {
            initialNeedsCheckTotal.value = currentFlagged;
        }
    },
    { deep: false },
);

const totalCheckableCount = computed(() => Math.max(initialNeedsCheckTotal.value, props.summary.needs_check_count));
const checkedCount = computed(() => Math.max(0, totalCheckableCount.value - props.summary.needs_check_count));

const columns: ReviewTableColumn[] = [
    { key: 'no', label: auditReview.columns.no, widthClass: 'w-12' },
    { key: 'description', label: auditReview.columns.description },
    { key: 'volumeUnit', label: auditReview.columns.volumeUnit },
    { key: 'unitPrice', label: auditReview.columns.unitPrice, align: 'right' },
    { key: 'subtotal', label: auditReview.columns.subtotal, align: 'right' },
    { key: 'status', label: auditReview.columns.status },
    { key: 'action', label: auditReview.columns.action, align: 'right', widthClass: 'w-28' },
];

const filteredItems = computed(() => {
    if (activeTab.value === 'all') {
        return props.items;
    }
    return props.items.filter((item) => {
        if (activeTab.value === 'needs_check') {
            return item.is_yellow;
        }
        return item.label === activeTab.value;
    });
});

const filterOptions = computed<ReviewFilterOption[]>(() => [
    { id: 'all', label: auditReview.filters.all, count: props.summary.total_items },
    { id: 'needs_check', label: auditReview.filters.needs_check, count: props.summary.needs_check_count },
    { id: 'above_standard', label: auditReview.filters.above_standard, count: props.summary.above_standard_count },
    { id: 'within_standard', label: auditReview.filters.within_standard, count: props.summary.within_standard_count },
    { id: 'no_reference', label: auditReview.filters.no_reference, count: props.summary.no_reference_count },
]);

const isAllCheckedEmpty = computed(
    () => props.items.length > 0 && activeTab.value === 'needs_check' && props.summary.needs_check_count === 0,
);

function handleFilterChange(filterId: string): void {
    activeTab.value = filterId as FilterTab;
    openRowId.value = null;
}

function nextNeedsCheckRow(currentId: number): AuditItemData | null {
    const remaining = props.items.filter((i) => i.is_yellow && i.id !== currentId);
    const after = remaining.find((i) => i.id > currentId);
    return after ?? remaining[0] ?? null;
}

function handleConfirmItem(item: AuditItemData): void {
    confirmedInSessionIds.value.add(item.id);
    const next = nextNeedsCheckRow(item.id);
    emit('confirmItem', item);
    openRowId.value = next ? next.id : null;
}

/**
 * Plain-language explanation for a row (DESIGN.md §9.5).
 * Computes volume x unit_price_rp directly so the user sees the real formula & numbers.
 */
function plainProblemText(item: AuditItemData): string {
    if (item.volume !== null && item.unit_price_rp !== null && item.amount_rp !== null) {
        const parsedVol = Number(String(item.volume).replace(',', '.'));
        if (Number.isFinite(parsedVol) && parsedVol > 0) {
            const expected = Math.round(parsedVol * item.unit_price_rp);
            if (Math.abs(expected - item.amount_rp) > 1) {
                return auditReview.row.multiplicationMismatch(
                    formatNumber(item.volume),
                    formatRupiah(item.unit_price_rp),
                    formatRupiah(expected),
                    formatRupiah(item.amount_rp),
                );
            }
        }
    }

    if (item.is_yellow) {
        const raw = item.reason_text?.trim() ?? '';
        if (raw !== '' && !/deviasi perkalian/i.test(raw)) {
            return raw;
        }
        return auditReview.row.genericNeedsCheck;
    }

    return auditReview.row.checkedDetail;
}

function isRowChecked(item: AuditItemData): boolean {
    return !item.is_yellow && (item.corrected || confirmedInSessionIds.value.has(item.id));
}

// Delete row confirmation Dialog (DESIGN.md §8.9)
const pendingDeleteItem = ref<AuditItemData | null>(null);

function requestDeleteItem(item: AuditItemData): void {
    pendingDeleteItem.value = item;
}

function confirmDeleteItem(): void {
    if (!pendingDeleteItem.value) {
        return;
    }
    const target = pendingDeleteItem.value;
    pendingDeleteItem.value = null;
    if (openRowId.value === target.id) {
        openRowId.value = null;
    }
    emit('deleteItem', target);
}

// Add Item state
const addForm = ref({
    raw_name: '',
    volume: '1',
    unit: '',
    unit_price_rp: 0,
    amount_rp: 0,
    standard_id: null as number | null,
});
const addStandardSearch = ref('');

function openAddModal(): void {
    addForm.value = {
        raw_name: '',
        volume: '1',
        unit: '',
        unit_price_rp: 0,
        amount_rp: 0,
        standard_id: null,
    };
    addStandardSearch.value = '';
    emit('update:isAddModalOpen', true);
}

const filteredAddStandards = computed(() => {
    if (!addStandardSearch.value.trim()) {
        return props.priceStandards.slice(0, 50);
    }
    const q = addStandardSearch.value.toLowerCase();
    return props.priceStandards.filter((s) => s.name.toLowerCase().includes(q) || s.code.toLowerCase().includes(q));
});

function selectAddStandard(std: PriceStandardItem): void {
    addForm.value.standard_id = std.id;
    addStandardSearch.value = `${std.name} (${std.unit}) - ${formatRupiah(std.price_rp)}`;
    if (!addForm.value.unit) {
        addForm.value.unit = std.unit;
    }
    if (!addForm.value.unit_price_rp) {
        addForm.value.unit_price_rp = std.price_rp;
    }
}

function submitAddForm(): void {
    emit('submitAdd', {
        raw_name: addForm.value.raw_name,
        volume: addForm.value.volume,
        unit: addForm.value.unit,
        unit_price_rp: addForm.value.unit_price_rp,
        amount_rp: addForm.value.amount_rp || null,
        standard_id: addForm.value.standard_id,
    });
}

// Edit Item state
const isEditModalOpen = ref(false);
const editingItem = ref<AuditItemData | null>(null);
const editForm = ref({
    raw_name: '',
    volume: '',
    unit: '',
    unit_price_rp: 0,
    amount_rp: 0,
    standard_id: null as number | null,
});
const editStandardSearch = ref('');

const filteredEditStandards = computed(() => {
    if (!editStandardSearch.value.trim()) {
        return props.priceStandards.slice(0, 50);
    }
    const q = editStandardSearch.value.toLowerCase();
    return props.priceStandards.filter((s) => s.name.toLowerCase().includes(q) || s.code.toLowerCase().includes(q));
});

function openEditModal(item: AuditItemData): void {
    editingItem.value = item;
    editForm.value = {
        raw_name: item.raw_name,
        volume: item.volume ?? '1',
        unit: item.unit ?? '',
        unit_price_rp: item.unit_price_rp ?? 0,
        amount_rp: item.amount_rp ?? 0,
        standard_id: item.standard_id,
    };
    editStandardSearch.value = item.standard?.name ?? '';
    isEditModalOpen.value = true;
}

function selectEditStandard(std: PriceStandardItem): void {
    editForm.value.standard_id = std.id;
    editStandardSearch.value = `${std.name} (${std.unit}) - ${formatRupiah(std.price_rp)}`;
    if (!editForm.value.unit) {
        editForm.value.unit = std.unit;
    }
}

function clearEditStandard(): void {
    editForm.value.standard_id = null;
    editStandardSearch.value = '';
}

function submitEditForm(): void {
    if (!editingItem.value) {
        return;
    }
    emit('submitEdit', editingItem.value.id, {
        raw_name: editForm.value.raw_name,
        volume: editForm.value.volume,
        unit: editForm.value.unit,
        unit_price_rp: editForm.value.unit_price_rp,
        amount_rp: editForm.value.amount_rp || null,
        standard_id: editForm.value.standard_id,
    });
    isEditModalOpen.value = false;
    editingItem.value = null;
}
</script>

<template>
    <div class="space-y-4">
        <ReviewTable
            v-model:open-row-id="openRowId"
            :rows="filteredItems"
            :columns="columns"
            caption="Daftar rincian anggaran belanja (RAB)"
            :filters="filterOptions"
            :active-filter="activeTab"
            :page-size="25"
            :checked-count="checkedCount"
            :total-checkable-count="totalCheckableCount"
            :is-highlighted="(row) => row.is_yellow"
            :empty-title="
                items.length === 0
                    ? auditReview.empty.noItemsTitle
                    : isAllCheckedEmpty
                      ? auditReview.empty.allCheckedTitle
                      : auditReview.empty.filteredTitle
            "
            :empty-description="
                items.length === 0
                    ? auditReview.empty.noItemsDescription
                    : isAllCheckedEmpty
                      ? auditReview.empty.allCheckedDescription
                      : auditReview.empty.filteredDescription
            "
            :empty-illustration="items.length === 0 ? 'plang-empty' : 'search-empty'"
            @update:active-filter="handleFilterChange"
        >
            <template #toolbarAction>
                <Button v-if="isEditable" type="button" variant="secondary" size="sm" @click="openAddModal">
                    {{ auditReview.toolbar.addRow }}
                </Button>
            </template>

            <template #emptyAction>
                <Button
                    v-if="isAllCheckedEmpty && summary.can_publish"
                    type="button"
                    variant="secondary"
                    size="sm"
                    @click="emit('openWizard')"
                >
                    {{ auditReview.empty.allCheckedAction }}
                </Button>
                <Button
                    v-else-if="items.length > 0 && activeTab !== 'all'"
                    type="button"
                    variant="secondary"
                    size="sm"
                    @click="handleFilterChange('all')"
                >
                    {{ auditReview.empty.filteredAction }}
                </Button>
            </template>

            <!-- Desktop row (1 line, h-16, no yellow box inside cell) -->
            <template #row="{ row: item, isOpen, toggle }">
                <td class="w-12 px-3 py-3 align-middle text-sm text-content-secondary tabular-nums">
                    {{ String(item.position).padStart(2, '0') }}
                </td>

                <td class="px-3 py-3 align-middle">
                    <p class="line-clamp-2 font-medium text-content">{{ item.raw_name }}</p>
                    <p
                        v-if="item.standard || item.standard_price_rp"
                        class="mt-0.5 truncate text-sm text-content-secondary tabular-nums"
                    >
                        {{ auditReview.row.standardPricePrefix }}
                        {{ formatRupiah(item.standard_price_rp ?? item.standard?.price_rp ?? 0) }}
                        <template v-if="item.standard?.unit"> / {{ item.standard.unit }}</template>
                    </p>
                    <p v-else class="mt-0.5 truncate text-sm text-content-secondary">
                        {{ auditReview.row.noStandardPrice }}
                    </p>
                </td>

                <td class="px-3 py-3 align-middle whitespace-nowrap text-content tabular-nums">
                    {{ item.volume !== null ? `${formatNumber(item.volume)} ${item.unit ?? ''}`.trim() : '-' }}
                </td>

                <td class="px-3 py-3 text-right align-middle whitespace-nowrap text-content tabular-nums">
                    {{ item.unit_price_rp ? formatRupiah(item.unit_price_rp) : '-' }}
                </td>

                <td class="px-3 py-3 text-right align-middle font-semibold whitespace-nowrap text-content tabular-nums">
                    {{ item.amount_rp ? formatRupiah(item.amount_rp) : '-' }}
                </td>

                <td class="px-3 py-3 align-middle whitespace-nowrap">
                    <Badge v-if="isRowChecked(item) && item.label === 'within_standard'" color="positive">
                        {{ auditReview.row.checkedBadge }}
                    </Badge>
                    <PriceLabel
                        v-else
                        :label="item.is_yellow ? 'needs_check' : item.label"
                        :percent-above="item.over_pct ? formatPercentAbove(item.over_pct) : null"
                    />
                </td>

                <td class="w-28 px-3 py-3 text-right align-middle whitespace-nowrap">
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        :aria-expanded="isOpen"
                        :aria-controls="`review-panel-${item.id}`"
                        @click="toggle"
                    >
                        {{ isOpen ? auditReview.row.closeInspect : auditReview.row.inspect }}
                    </Button>
                </td>
            </template>

            <!-- Mobile card (< md, zero horizontal scroll) -->
            <template #mobileCard="{ row: item, isOpen, toggle }">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-2 text-sm font-medium text-content">
                            <span class="text-content-secondary tabular-nums">
                                {{ String(item.position).padStart(2, '0') }}.
                            </span>
                            {{ item.raw_name }}
                        </p>
                        <p
                            v-if="item.standard || item.standard_price_rp"
                            class="mt-0.5 text-sm text-content-secondary tabular-nums"
                        >
                            {{ auditReview.row.standardPricePrefix }}
                            {{ formatRupiah(item.standard_price_rp ?? item.standard?.price_rp ?? 0) }}
                            <template v-if="item.standard?.unit"> / {{ item.standard.unit }}</template>
                        </p>
                        <p v-else class="mt-0.5 text-sm text-content-secondary">
                            {{ auditReview.row.noStandardPrice }}
                        </p>
                    </div>
                    <Badge v-if="isRowChecked(item) && item.label === 'within_standard'" color="positive">
                        {{ auditReview.row.checkedBadge }}
                    </Badge>
                    <PriceLabel
                        v-else
                        :label="item.is_yellow ? 'needs_check' : item.label"
                        :percent-above="item.over_pct ? formatPercentAbove(item.over_pct) : null"
                    />
                </div>

                <div class="mt-3 grid grid-cols-3 gap-2 border-t border-stroke pt-3 text-sm">
                    <div>
                        <span class="text-xs text-content-secondary">{{ auditReview.columns.volumeUnit }}</span>
                        <p class="font-medium text-content tabular-nums">
                            {{ item.volume !== null ? `${formatNumber(item.volume)} ${item.unit ?? ''}`.trim() : '-' }}
                        </p>
                    </div>
                    <div>
                        <span class="text-xs text-content-secondary">{{ auditReview.columns.unitPrice }}</span>
                        <p class="font-medium text-content tabular-nums">
                            {{ item.unit_price_rp ? formatRupiah(item.unit_price_rp) : '-' }}
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-content-secondary">{{ auditReview.columns.subtotal }}</span>
                        <p class="font-semibold text-content tabular-nums">
                            {{ item.amount_rp ? formatRupiah(item.amount_rp) : '-' }}
                        </p>
                    </div>
                </div>

                <div class="mt-3 flex justify-end border-t border-stroke pt-3">
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        :aria-expanded="isOpen"
                        :aria-controls="`review-panel-${item.id}`"
                        @click="toggle"
                    >
                        {{ isOpen ? auditReview.row.closeInspect : auditReview.row.inspect }}
                    </Button>
                </div>
            </template>

            <!-- Expanded 2-column action panel (§8.8 & §8.9) -->
            <template #panel="{ row: item }">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- Left: plain-language explanation -->
                    <div class="space-y-1.5">
                        <h3 class="text-sm font-semibold text-content">
                            {{ auditReview.row.panelProblemHeading }}
                        </h3>
                        <p class="text-sm text-content-secondary">
                            {{ plainProblemText(item) }}
                        </p>
                    </div>

                    <!-- Right: helper sentence + horizontal button group -->
                    <div class="space-y-2.5">
                        <h3 class="text-sm font-semibold text-content">
                            {{ auditReview.row.panelActionHeading }}
                        </h3>
                        <p class="text-sm text-content-secondary">
                            {{ auditReview.row.panelActionHelper }}
                        </p>

                        <div v-if="isEditable" class="flex flex-wrap items-center gap-2 pt-1">
                            <Button
                                v-if="item.is_yellow"
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="handleConfirmItem(item)"
                            >
                                <svg
                                    class="h-4 w-4 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    aria-hidden="true"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>{{ auditReview.row.confirmCorrect }}</span>
                            </Button>

                            <Button type="button" variant="secondary" size="sm" @click="openEditModal(item)">
                                <svg
                                    class="h-4 w-4 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15.232 5.232l3.536 3.536M9 11l6-6 3 3-6 6H9v-3z"
                                    />
                                </svg>
                                <span>{{ auditReview.row.editData }}</span>
                            </Button>

                            <Button
                                v-if="nextNeedsCheckRow(item.id)"
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="openRowId = nextNeedsCheckRow(item.id)?.id ?? null"
                            >
                                {{ auditReview.row.nextNeedsCheck }}
                            </Button>

                            <Button
                                type="button"
                                variant="ghost-danger"
                                size="sm"
                                class="sm:ml-auto"
                                @click="requestDeleteItem(item)"
                            >
                                <svg
                                    class="h-4 w-4 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3m-7 0h8"
                                    />
                                </svg>
                                <span>{{ auditReview.row.deleteRow }}</span>
                            </Button>
                        </div>
                    </div>
                </div>
            </template>
        </ReviewTable>

        <!-- Delete Row Confirmation Dialog (§8.9) -->
        <Dialog
            :open="pendingDeleteItem !== null"
            :title="auditReview.row.deleteDialogTitle"
            persistent
            @close="pendingDeleteItem = null"
        >
            <p v-if="pendingDeleteItem" class="text-sm text-content-secondary">
                {{ auditReview.row.deleteDialogBody(pendingDeleteItem.raw_name) }}
            </p>
            <template #actions>
                <Button type="button" variant="secondary" @click="pendingDeleteItem = null">
                    {{ auditReview.row.cancel }}
                </Button>
                <Button type="button" variant="danger" @click="confirmDeleteItem">
                    {{ auditReview.row.deleteDialogConfirm }}
                </Button>
            </template>
        </Dialog>

        <!-- Add Item Dialog -->
        <Dialog
            :open="isAddModalOpen"
            title="Tambah baris belanja manual"
            @close="emit('update:isAddModalOpen', false)"
        >
            <form id="add-item-form" class="space-y-4" @submit.prevent="submitAddForm">
                <div>
                    <label class="block text-sm font-medium text-content" for="add-raw-name">
                        Uraian material / upah <span class="text-negative">*</span>
                    </label>
                    <input
                        id="add-raw-name"
                        v-model="addForm.raw_name"
                        type="text"
                        required
                        placeholder="Contoh: Semen Portland 50kg (Gresik)"
                        class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content"
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-content" for="add-vol">
                            Volume <span class="text-negative">*</span>
                        </label>
                        <input
                            id="add-vol"
                            v-model="addForm.volume"
                            type="text"
                            required
                            placeholder="Contoh: 100"
                            class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content tabular-nums"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-content" for="add-unit">
                            Satuan <span class="text-negative">*</span>
                        </label>
                        <input
                            id="add-unit"
                            v-model="addForm.unit"
                            type="text"
                            required
                            placeholder="Contoh: sak, m3, HOK"
                            class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-content" for="add-price">
                            Harga satuan (Rp) <span class="text-negative">*</span>
                        </label>
                        <input
                            id="add-price"
                            v-model.number="addForm.unit_price_rp"
                            type="number"
                            min="0"
                            required
                            placeholder="Contoh: 68000"
                            class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content tabular-nums"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-content" for="add-subtotal">
                            Jumlah subtotal (Rp)
                        </label>
                        <input
                            id="add-subtotal"
                            v-model.number="addForm.amount_rp"
                            type="number"
                            min="0"
                            :placeholder="
                                addForm.volume && addForm.unit_price_rp
                                    ? String(Math.round(Number(addForm.volume) * addForm.unit_price_rp))
                                    : 'Otomatis'
                            "
                            class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content tabular-nums"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-content" for="add-standard-search">
                        Acuan standar harga
                    </label>
                    <input
                        id="add-standard-search"
                        v-model="addStandardSearch"
                        type="text"
                        placeholder="Ketik untuk mencari standar harga..."
                        class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content"
                    />
                    <div
                        v-if="filteredAddStandards.length > 0 && addStandardSearch.trim() && !addForm.standard_id"
                        class="mt-2 max-h-36 overflow-y-auto rounded-md border border-stroke bg-surface p-1 shadow-sm"
                    >
                        <button
                            v-for="std in filteredAddStandards.slice(0, 8)"
                            :key="std.id"
                            type="button"
                            class="flex w-full items-center justify-between rounded-sm px-2.5 py-2 text-left text-xs text-content hover:bg-surface-muted"
                            @click="selectAddStandard(std)"
                        >
                            <span>{{ std.name }} ({{ std.unit }})</span>
                            <span class="font-semibold text-primary tabular-nums">
                                {{ formatRupiah(std.price_rp) }}
                            </span>
                        </button>
                    </div>
                </div>
            </form>

            <template #actions>
                <Button type="button" variant="secondary" @click="emit('update:isAddModalOpen', false)">
                    {{ auditReview.row.cancel }}
                </Button>
                <Button type="submit" form="add-item-form" variant="secondary" :loading="isSubmittingAdd">
                    {{ isSubmittingAdd ? 'Menyimpan...' : 'Simpan baris' }}
                </Button>
            </template>
        </Dialog>

        <!-- Edit Item Dialog -->
        <Dialog :open="isEditModalOpen" title="Koreksi data baris belanja" @close="isEditModalOpen = false">
            <form id="edit-item-form" class="space-y-4" @submit.prevent="submitEditForm">
                <div>
                    <label class="block text-sm font-medium text-content" for="edit-raw-name">
                        Uraian material / upah <span class="text-negative">*</span>
                    </label>
                    <input
                        id="edit-raw-name"
                        v-model="editForm.raw_name"
                        type="text"
                        required
                        class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content"
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-content" for="edit-vol">
                            Volume <span class="text-negative">*</span>
                        </label>
                        <input
                            id="edit-vol"
                            v-model="editForm.volume"
                            type="text"
                            required
                            class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content tabular-nums"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-content" for="edit-unit">
                            Satuan <span class="text-negative">*</span>
                        </label>
                        <input
                            id="edit-unit"
                            v-model="editForm.unit"
                            type="text"
                            required
                            placeholder="Contoh: sak, m3, HOK"
                            class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-content" for="edit-price">
                            Harga satuan (Rp) <span class="text-negative">*</span>
                        </label>
                        <input
                            id="edit-price"
                            v-model.number="editForm.unit_price_rp"
                            type="number"
                            min="0"
                            required
                            class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content tabular-nums"
                        />
                    </div>

                    <div>
                        <span class="block text-sm font-medium text-content">Subtotal terhitung</span>
                        <div
                            class="mt-1 flex h-11 items-center rounded-md border border-stroke bg-surface-subtle px-3 text-sm font-semibold text-content tabular-nums"
                        >
                            {{
                                formatRupiah(
                                    Math.round((parseFloat(editForm.volume) || 0) * (editForm.unit_price_rp || 0)),
                                )
                            }}
                        </div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-medium text-content" for="edit-standard-search">
                            Acuan standar harga
                        </label>
                        <button
                            v-if="editForm.standard_id"
                            type="button"
                            class="text-xs font-medium text-negative hover:underline"
                            @click="clearEditStandard"
                        >
                            Hapus acuan
                        </button>
                    </div>

                    <input
                        id="edit-standard-search"
                        v-model="editStandardSearch"
                        type="text"
                        placeholder="Ketik untuk mencari standar harga..."
                        class="mt-1 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content"
                    />

                    <div
                        v-if="editStandardSearch && !editForm.standard_id && filteredEditStandards.length > 0"
                        class="mt-1 max-h-36 overflow-y-auto rounded-md border border-stroke bg-surface text-xs shadow-sm"
                    >
                        <button
                            v-for="std in filteredEditStandards"
                            :key="std.id"
                            type="button"
                            class="w-full border-b border-stroke px-3 py-2 text-left last:border-0 hover:bg-surface-muted"
                            @click="selectEditStandard(std)"
                        >
                            <span class="font-semibold text-content">{{ std.name }}</span>
                            <span class="block text-xs text-content-secondary tabular-nums">
                                {{ std.code }} · {{ std.unit }} · {{ formatRupiah(std.price_rp) }}
                            </span>
                        </button>
                    </div>
                </div>
            </form>

            <template #actions>
                <Button type="button" variant="secondary" @click="isEditModalOpen = false">
                    {{ auditReview.row.cancel }}
                </Button>
                <Button type="submit" form="edit-item-form" variant="secondary" :loading="isSubmittingEdit">
                    {{ isSubmittingEdit ? 'Menyimpan...' : 'Simpan perubahan' }}
                </Button>
            </template>
        </Dialog>
    </div>
</template>
