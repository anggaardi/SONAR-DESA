<script setup lang="ts">
// Halaman Katalog Acuan Harga (/pemda/acuan). PRD-Fitur-Pemda S3 & docs/DESIGN.md §§7-10, §8.9.
// - AppLayout (active-nav="pemda-standards"), PageHeader dengan pemilih tahun, "Salin dari tahun lain" (secondary),
//   dan 1 tombol primary "Tambah acuan harga".
// - CRUD penuh (POST/PATCH/DELETE /pemda/acuan) + salin tahun (POST /pemda/acuan/salin-tahun),
//   otomatis read-only saat can_write === false (mode demo Pemda).

import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/dashboard/CardHeader.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import Dialog from '@/components/ui/Dialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Table from '@/components/ui/Table.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatNumber, formatRupiah } from '@/lib/format';
import { appNav, pemda } from '@/lib/labels';
import type { PemdaStandardRow, StandardsProps } from '@/types/pemda';

const props = defineProps<StandardsProps>();
const page = usePage();

const searchQuery = ref('');
const dismissedFlash = ref<string | null>(null);

const flashSuccess = computed(() => {
    const msg = page.props.flash?.success ?? null;
    return msg && msg !== dismissedFlash.value ? msg : null;
});

function dismissFlash(): void {
    dismissedFlash.value = page.props.flash?.success ?? null;
}

const tableColumns = computed<Array<{ key: string; label: string; align?: 'left' | 'right' }>>(() => {
    const base: Array<{ key: string; label: string; align?: 'left' | 'right' }> = [
        { key: 'code', label: pemda.standards.columns.code },
        { key: 'name', label: pemda.standards.columns.name },
        { key: 'unit', label: pemda.standards.columns.unit },
        { key: 'price', label: pemda.standards.columns.price, align: 'right' },
        { key: 'usage', label: pemda.standards.columns.usage },
    ];
    if (props.can_write) {
        base.push({ key: 'action', label: pemda.standards.columns.action, align: 'right' });
    }
    return base;
});

const otherYears = computed(() => props.years.filter((y) => y !== props.year));

const filteredStandards = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (q === '') {
        return props.standards;
    }
    return props.standards.filter((s) => [s.code, s.name, s.unit, s.source_ref].join(' ').toLowerCase().includes(q));
});

const isFilteredEmpty = computed(() => props.standards.length > 0 && filteredStandards.value.length === 0);

function changeYear(event: Event): void {
    const nextYear = Number((event.target as HTMLSelectElement).value);
    if (!Number.isFinite(nextYear) || nextYear === props.year) {
        return;
    }
    router.get('/pemda/acuan', { year: nextYear }, { preserveScroll: true });
}

// Create / Edit dialog state
const showFormDialog = ref(false);
const editingStandard = ref<PemdaStandardRow | null>(null);
const standardForm = useForm({
    code: '',
    name: '',
    unit: '',
    price_rp: '',
    year: props.year,
    source_ref: '',
});

function openCreateDialog(): void {
    editingStandard.value = null;
    standardForm.reset();
    standardForm.clearErrors();
    standardForm.year = props.year;
    standardForm.source_ref = `Perbup SSH Kab. ${props.regency} ${props.year}`;
    showFormDialog.value = true;
}

function openEditDialog(row: PemdaStandardRow): void {
    editingStandard.value = row;
    standardForm.clearErrors();
    standardForm.code = row.code;
    standardForm.name = row.name;
    standardForm.unit = row.unit;
    standardForm.price_rp = String(row.price_rp);
    standardForm.year = props.year;
    standardForm.source_ref = row.source_ref;
    showFormDialog.value = true;
}

function closeFormDialog(): void {
    showFormDialog.value = false;
    editingStandard.value = null;
}

function submitStandardForm(): void {
    if (!props.can_write) {
        return;
    }
    const payload = {
        code: standardForm.code.trim(),
        name: standardForm.name.trim(),
        unit: standardForm.unit.trim(),
        price_rp: Number(standardForm.price_rp),
        year: props.year,
        source_ref: standardForm.source_ref.trim(),
    };

    if (editingStandard.value) {
        standardForm
            .transform(() => payload)
            .patch(`/pemda/acuan/${editingStandard.value.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    closeFormDialog();
                },
            });
    } else {
        standardForm
            .transform(() => payload)
            .post('/pemda/acuan', {
                preserveScroll: true,
                onSuccess: () => {
                    closeFormDialog();
                },
            });
    }
}

// Delete confirmation dialog state
const deletingStandard = ref<PemdaStandardRow | null>(null);
const deleteForm = useForm<{ standard?: string }>({});

function openDeleteDialog(row: PemdaStandardRow): void {
    deletingStandard.value = row;
    deleteForm.clearErrors();
}

function closeDeleteDialog(): void {
    deletingStandard.value = null;
}

function confirmDelete(): void {
    if (!deletingStandard.value || !props.can_write) {
        return;
    }
    deleteForm.delete(`/pemda/acuan/${deletingStandard.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            closeDeleteDialog();
        },
    });
}

// Copy catalog from another year dialog state
const showCopyDialog = ref(false);
const copyForm = useForm({
    from_year: props.fallback_year ?? otherYears.value[0] ?? props.year - 1,
    to_year: props.year,
});

function openCopyDialog(prefillFromYear?: number): void {
    copyForm.clearErrors();
    copyForm.from_year = prefillFromYear ?? props.fallback_year ?? otherYears.value[0] ?? props.year - 1;
    copyForm.to_year = props.year;
    showCopyDialog.value = true;
}

function closeCopyDialog(): void {
    showCopyDialog.value = false;
}

function submitCopyYear(): void {
    if (!props.can_write) {
        return;
    }
    copyForm.to_year = props.year;
    copyForm.post('/pemda/acuan/salin-tahun', {
        preserveScroll: true,
        onSuccess: () => {
            closeCopyDialog();
        },
    });
}
</script>

<template>
    <AppLayout active-nav="pemda-standards" :regency="regency" :show-topbar="false">
        <Head :title="`${pemda.standards.title} · Kab. ${regency}`" />

        <PageHeader
            :title="pemda.standards.title"
            :description="pemda.standards.description(regency, year)"
            :breadcrumbs="[
                { label: appNav.items.pemdaRecap, href: `/pemda?year=${year}` },
                { label: pemda.standards.title },
            ]"
        >
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <label for="pemda-standards-year" class="sr-only">{{ pemda.yearLabel }}</label>
                    <select
                        id="pemda-standards-year"
                        :value="year"
                        class="h-10 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium text-content tabular-nums"
                        @change="changeYear"
                    >
                        <option v-for="y in years" :key="y" :value="y">TA {{ y }}</option>
                    </select>

                    <Button
                        v-if="can_write && otherYears.length > 0"
                        type="button"
                        variant="secondary"
                        @click="openCopyDialog()"
                    >
                        {{ pemda.standards.copyYearAction }}
                    </Button>

                    <Button v-if="can_write" type="button" variant="primary" @click="openCreateDialog">
                        {{ pemda.standards.addAction }}
                    </Button>
                </div>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-6">
            <Alert v-if="flashSuccess" color="positive" dismissible @dismiss="dismissFlash">
                {{ flashSuccess }}
            </Alert>

            <Alert v-if="!can_write" color="info" :title="pemda.demoReadOnlyTitle">
                {{ pemda.demoReadOnlyBody }}
            </Alert>

            <!-- Banner salin tahun bila katalog tahun aktif kosong tapi ada tahun sebelumnya -->
            <Alert
                v-if="standards.length === 0 && fallback_year !== null"
                color="warning"
                :title="pemda.standards.fallbackTitle(year)"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <span>{{ pemda.standards.fallbackBody(fallback_year, year) }}</span>
                    <Button
                        v-if="can_write"
                        type="button"
                        variant="secondary"
                        size="sm"
                        @click="openCopyDialog(fallback_year)"
                    >
                        {{ pemda.standards.fallbackCopyAction(fallback_year) }}
                    </Button>
                </div>
            </Alert>

            <Card padding="app" class="flex flex-col gap-5">
                <CardHeader :title="`${pemda.standards.title} · TA ${year}`">
                    <template #controls>
                        <Badge color="neutral">{{ pemda.standards.countChip(filteredStandards.length) }}</Badge>
                    </template>
                </CardHeader>

                <div class="relative w-full max-w-md">
                    <label for="pemda-standards-search" class="sr-only">{{ pemda.standards.searchPlaceholder }}</label>
                    <svg
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-content-secondary"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.75"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"
                        />
                    </svg>
                    <input
                        id="pemda-standards-search"
                        v-model="searchQuery"
                        type="search"
                        :placeholder="pemda.standards.searchPlaceholder"
                        class="h-10 w-full rounded-md border border-stroke-strong bg-surface pr-3 pl-9 text-sm text-content placeholder:text-content-tertiary"
                    />
                </div>

                <EmptyState
                    v-if="standards.length === 0"
                    :title="pemda.standards.emptyTitle"
                    :description="pemda.standards.emptyDescription"
                    illustration="plang-empty"
                >
                    <Button v-if="can_write" type="button" variant="secondary" @click="openCreateDialog">
                        {{ pemda.standards.addAction }}
                    </Button>
                </EmptyState>

                <EmptyState
                    v-else-if="isFilteredEmpty"
                    :title="pemda.standards.emptyFilteredTitle"
                    :description="pemda.standards.emptyFilteredDescription"
                    illustration="search-empty"
                >
                    <Button type="button" variant="secondary" @click="searchQuery = ''">
                        {{ pemda.standards.resetFilter }}
                    </Button>
                </EmptyState>

                <Table v-else :columns="tableColumns" :caption="pemda.standards.title" stack-on-mobile>
                    <tr v-for="row in filteredStandards" :key="row.id">
                        <td
                            :data-label="pemda.standards.columns.code"
                            class="px-4 py-3 font-medium whitespace-nowrap text-content tabular-nums"
                        >
                            {{ row.code }}
                        </td>

                        <td :data-label="pemda.standards.columns.name" class="px-4 py-3">
                            <p class="font-medium text-content">{{ row.name }}</p>
                            <p class="text-sm text-content-secondary">{{ row.source_ref }}</p>
                        </td>

                        <td :data-label="pemda.standards.columns.unit" class="px-4 py-3 whitespace-nowrap text-content">
                            {{ row.unit }}
                        </td>

                        <td
                            :data-label="pemda.standards.columns.price"
                            class="px-4 py-3 text-right font-medium whitespace-nowrap text-content tabular-nums"
                        >
                            {{ formatRupiah(row.price_rp) }}
                        </td>

                        <td :data-label="pemda.standards.columns.usage" class="px-4 py-3 whitespace-nowrap">
                            <Badge :color="row.used_count > 0 ? 'info' : 'neutral'">
                                {{
                                    row.used_count > 0
                                        ? pemda.standards.usageCount(row.used_count)
                                        : pemda.standards.unusedLabel
                                }}
                            </Badge>
                        </td>

                        <td
                            v-if="can_write"
                            :data-label="pemda.standards.columns.action"
                            class="px-4 py-3 text-right whitespace-nowrap"
                        >
                            <div class="inline-flex items-center justify-end gap-2">
                                <Button type="button" variant="secondary" size="sm" @click="openEditDialog(row)">
                                    {{ pemda.standards.editAction }}
                                </Button>
                                <Button
                                    v-if="row.used_count === 0"
                                    type="button"
                                    variant="ghost-danger"
                                    size="sm"
                                    @click="openDeleteDialog(row)"
                                >
                                    {{ pemda.standards.deleteAction }}
                                </Button>
                                <span v-else class="text-sm text-content-secondary">
                                    {{ pemda.standards.cannotDeleteHint }}
                                </span>
                            </div>
                        </td>
                    </tr>
                </Table>
            </Card>
        </div>

        <!-- Dialog Tambah / Ubah Acuan Harga -->
        <Dialog
            :open="showFormDialog"
            :title="editingStandard ? pemda.standards.form.editTitle : pemda.standards.form.createTitle"
            @close="closeFormDialog"
        >
            <form id="pemda-standard-form" class="space-y-4" @submit.prevent="submitStandardForm">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="std-code" class="text-sm font-medium text-content">
                            {{ pemda.standards.form.codeLabel }}
                        </label>
                        <input
                            id="std-code"
                            v-model="standardForm.code"
                            type="text"
                            required
                            :placeholder="pemda.standards.form.codePlaceholder"
                            class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                        />
                        <p v-if="standardForm.errors.code" class="text-sm text-negative">
                            {{ standardForm.errors.code }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="std-unit" class="text-sm font-medium text-content">
                            {{ pemda.standards.form.unitLabel }}
                        </label>
                        <input
                            id="std-unit"
                            v-model="standardForm.unit"
                            type="text"
                            required
                            :placeholder="pemda.standards.form.unitPlaceholder"
                            class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                        />
                        <p v-if="standardForm.errors.unit" class="text-sm text-negative">
                            {{ standardForm.errors.unit }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="std-name" class="text-sm font-medium text-content">
                        {{ pemda.standards.form.nameLabel }}
                    </label>
                    <input
                        id="std-name"
                        v-model="standardForm.name"
                        type="text"
                        required
                        :placeholder="pemda.standards.form.namePlaceholder"
                        class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                    />
                    <p v-if="standardForm.errors.name" class="text-sm text-negative">
                        {{ standardForm.errors.name }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="std-price" class="text-sm font-medium text-content">
                        {{ pemda.standards.form.priceLabel }}
                    </label>
                    <input
                        id="std-price"
                        v-model="standardForm.price_rp"
                        type="number"
                        min="1"
                        step="1"
                        required
                        :placeholder="pemda.standards.form.pricePlaceholder"
                        class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content tabular-nums placeholder:text-content-tertiary"
                    />
                    <p v-if="standardForm.errors.price_rp" class="text-sm text-negative">
                        {{ standardForm.errors.price_rp }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="std-source" class="text-sm font-medium text-content">
                        {{ pemda.standards.form.sourceRefLabel }}
                    </label>
                    <input
                        id="std-source"
                        v-model="standardForm.source_ref"
                        type="text"
                        required
                        :placeholder="pemda.standards.form.sourceRefPlaceholder"
                        class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                    />
                    <p v-if="standardForm.errors.source_ref" class="text-sm text-negative">
                        {{ standardForm.errors.source_ref }}
                    </p>
                </div>
            </form>

            <template #actions>
                <Button type="button" variant="secondary" @click="closeFormDialog">
                    {{ pemda.standards.form.cancel }}
                </Button>
                <Button type="submit" form="pemda-standard-form" variant="primary" :loading="standardForm.processing">
                    {{
                        standardForm.processing
                            ? pemda.standards.form.saving
                            : editingStandard
                              ? pemda.standards.form.saveEdit
                              : pemda.standards.form.saveCreate
                    }}
                </Button>
            </template>
        </Dialog>

        <!-- Dialog Konfirmasi Hapus Acuan (§8.9) -->
        <Dialog
            :open="deletingStandard !== null"
            :title="pemda.standards.deleteDialog.title"
            persistent
            @close="closeDeleteDialog"
        >
            <div v-if="deletingStandard" class="space-y-3">
                <p class="text-sm text-content-secondary">
                    {{ pemda.standards.deleteDialog.body(deletingStandard.code, deletingStandard.name) }}
                </p>
                <Alert v-if="deleteForm.errors.standard" color="negative">
                    {{ deleteForm.errors.standard }}
                </Alert>
            </div>

            <template #actions>
                <Button type="button" variant="secondary" @click="closeDeleteDialog">
                    {{ pemda.standards.deleteDialog.cancel }}
                </Button>
                <Button type="button" variant="danger" :loading="deleteForm.processing" @click="confirmDelete">
                    {{ pemda.standards.deleteDialog.confirm }}
                </Button>
            </template>
        </Dialog>

        <!-- Dialog Salin Katalog Tahun -->
        <Dialog :open="showCopyDialog" :title="pemda.standards.copyDialog.title" @close="closeCopyDialog">
            <form id="pemda-copy-year-form" class="space-y-4" @submit.prevent="submitCopyYear">
                <p class="text-sm text-content-secondary">
                    {{ pemda.standards.copyDialog.body(year) }}
                </p>

                <div class="flex flex-col gap-1.5">
                    <label for="copy-from-year" class="text-sm font-medium text-content">
                        {{ pemda.standards.copyDialog.fromYearLabel }}
                    </label>
                    <select
                        id="copy-from-year"
                        v-model.number="copyForm.from_year"
                        class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content tabular-nums"
                    >
                        <option v-for="y in otherYears" :key="y" :value="y">TA {{ formatNumber(y) }}</option>
                    </select>
                    <p v-if="copyForm.errors.from_year" class="text-sm text-negative">
                        {{ copyForm.errors.from_year }}
                    </p>
                </div>
            </form>

            <template #actions>
                <Button type="button" variant="secondary" @click="closeCopyDialog">
                    {{ pemda.standards.copyDialog.cancel }}
                </Button>
                <Button type="submit" form="pemda-copy-year-form" variant="primary" :loading="copyForm.processing">
                    {{ copyForm.processing ? pemda.standards.copyDialog.copying : pemda.standards.copyDialog.confirm }}
                </Button>
            </template>
        </Dialog>
    </AppLayout>
</template>
