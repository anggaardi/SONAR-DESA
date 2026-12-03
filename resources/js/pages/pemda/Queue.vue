<script setup lang="ts">
// Halaman Antrean Tanpa Acuan (/pemda/tanpa-acuan). PRD-Fitur-Pemda S4 & docs/DESIGN.md §§7-10, §8.12.
// - AppLayout (active-nav="pemda-queue"), PageHeader dengan pemilih tahun & tautan ke Katalog acuan.
// - Tabs ("Belum ada acuan" / "Sudah dibuatkan acuan") dengan chip jumlah.
// - Tabel antrean lintas desa beserta harga tengah desa, serta Dialog "Buat acuan" yang mengisi
//   otomatis nama, satuan, dan harga tengah lalu mengirim POST /pemda/acuan.

import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import Dialog from '@/components/ui/Dialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Table from '@/components/ui/Table.vue';
import Tabs, { type TabItem } from '@/components/ui/Tabs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';
import { appNav, pemda } from '@/lib/labels';
import type { PemdaQueueGroup, QueueProps } from '@/types/pemda';

const props = defineProps<QueueProps>();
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

const tabs = computed<TabItem[]>(() => [
    { id: 'open', label: pemda.queue.tabOpen, count: props.counts.open, controlsId: 'panel-queue-open' },
    { id: 'covered', label: pemda.queue.tabCovered, count: props.counts.covered, controlsId: 'panel-queue-covered' },
]);

const tableColumns = [
    { key: 'item', label: pemda.queue.columns.item },
    { key: 'spread', label: pemda.queue.columns.spread },
    { key: 'median', label: pemda.queue.columns.median, align: 'right' as const },
    { key: 'action', label: pemda.queue.columns.action, align: 'right' as const },
];

const filteredGroups = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (q === '') {
        return props.groups;
    }
    return props.groups.filter((g) =>
        [g.sample_name, ...g.units, ...g.village_names].join(' ').toLowerCase().includes(q),
    );
});

const isFilteredEmpty = computed(() => props.groups.length > 0 && filteredGroups.value.length === 0);

function changeYear(event: Event): void {
    const nextYear = Number((event.target as HTMLSelectElement).value);
    if (!Number.isFinite(nextYear) || nextYear === props.year) {
        return;
    }
    router.get('/pemda/tanpa-acuan', { year: nextYear, tab: props.tab }, { preserveScroll: true });
}

function handleTabChange(nextTab: string): void {
    if (nextTab === props.tab) {
        return;
    }
    router.get('/pemda/tanpa-acuan', { year: props.year, tab: nextTab }, { preserveScroll: true });
}

function formatVillagePreview(names: string[]): string {
    if (names.length <= 3) {
        return names.join(', ');
    }
    return `${names.slice(0, 3).join(', ')} +${names.length - 3} lainnya`;
}

// Dialog "Buat acuan" pre-filled from queue group
const activeGroup = ref<PemdaQueueGroup | null>(null);
const createForm = useForm({
    code: '',
    name: '',
    unit: '',
    price_rp: '',
    year: props.year,
    source_ref: '',
});

function openCreateFromGroup(group: PemdaQueueGroup): void {
    activeGroup.value = group;
    createForm.reset();
    createForm.clearErrors();
    createForm.code = '';
    createForm.name = group.sample_name;
    createForm.unit = group.median_unit ?? group.units[0] ?? '';
    createForm.price_rp = group.median_unit_price_rp !== null ? String(group.median_unit_price_rp) : '';
    createForm.year = props.year;
    createForm.source_ref = `Perbup SSH Kab. ${props.regency} ${props.year}`;
}

function closeCreateDialog(): void {
    activeGroup.value = null;
}

function submitCreateFromQueue(): void {
    if (!props.can_write || !activeGroup.value) {
        return;
    }
    createForm
        .transform((data) => ({
            code: data.code.trim(),
            name: data.name.trim(),
            unit: data.unit.trim(),
            price_rp: Number(data.price_rp),
            year: props.year,
            source_ref: data.source_ref.trim(),
        }))
        .post('/pemda/acuan', {
            preserveScroll: true,
            onSuccess: () => {
                closeCreateDialog();
            },
        });
}
</script>

<template>
    <AppLayout active-nav="pemda-queue" :regency="regency" :show-topbar="false">
        <Head :title="`${pemda.queue.title} · Kab. ${regency}`" />

        <PageHeader
            :title="pemda.queue.title"
            :description="pemda.queue.description(regency, year)"
            :breadcrumbs="[
                { label: appNav.items.pemdaRecap, href: `/pemda?year=${year}` },
                { label: pemda.queue.title },
            ]"
        >
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <label for="pemda-queue-year" class="sr-only">{{ pemda.yearLabel }}</label>
                    <select
                        id="pemda-queue-year"
                        :value="year"
                        class="h-10 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium text-content tabular-nums"
                        @change="changeYear"
                    >
                        <option v-for="y in years" :key="y" :value="y">TA {{ y }}</option>
                    </select>

                    <Button :href="`/pemda/acuan?year=${year}`" variant="secondary">
                        {{ pemda.queue.openStandardsAction }}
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

            <Tabs
                :model-value="tab"
                :items="tabs"
                aria-label="Filter status antrean tanpa acuan"
                @update:model-value="handleTabChange"
            />

            <div :id="`panel-queue-${tab}`" role="tabpanel" :aria-labelledby="`tab-${tab}`">
                <Card padding="app" class="flex flex-col gap-5">
                    <div class="relative w-full max-w-md">
                        <label for="pemda-queue-search" class="sr-only">{{ pemda.queue.searchPlaceholder }}</label>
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
                            id="pemda-queue-search"
                            v-model="searchQuery"
                            type="search"
                            :placeholder="pemda.queue.searchPlaceholder"
                            class="h-10 w-full rounded-md border border-stroke-strong bg-surface pr-3 pl-9 text-sm text-content placeholder:text-content-tertiary"
                        />
                    </div>

                    <EmptyState
                        v-if="groups.length === 0"
                        :title="tab === 'open' ? pemda.queue.emptyOpenTitle : pemda.queue.emptyCoveredTitle"
                        :description="
                            tab === 'open' ? pemda.queue.emptyOpenDescription : pemda.queue.emptyCoveredDescription
                        "
                        illustration="search-empty"
                    />

                    <EmptyState
                        v-else-if="isFilteredEmpty"
                        :title="pemda.queue.emptyFilteredTitle"
                        :description="pemda.queue.emptyFilteredDescription"
                        illustration="search-empty"
                    >
                        <Button type="button" variant="secondary" @click="searchQuery = ''">
                            {{ pemda.queue.resetFilter }}
                        </Button>
                    </EmptyState>

                    <Table v-else :columns="tableColumns" :caption="pemda.queue.title" stack-on-mobile>
                        <tr v-for="group in filteredGroups" :key="group.key">
                            <td :data-label="pemda.queue.columns.item" class="px-4 py-3">
                                <p class="font-medium text-content">{{ group.sample_name }}</p>
                                <p class="text-sm text-content-secondary">Satuan: {{ group.units.join(', ') }}</p>
                            </td>

                            <td :data-label="pemda.queue.columns.spread" class="px-4 py-3">
                                <div class="space-y-1">
                                    <Badge color="neutral">
                                        {{ pemda.queue.villageCount(group.village_count, group.item_count) }}
                                    </Badge>
                                    <p class="text-sm text-content-secondary">
                                        {{ formatVillagePreview(group.village_names) }}
                                    </p>
                                </div>
                            </td>

                            <td
                                :data-label="pemda.queue.columns.median"
                                class="px-4 py-3 text-right whitespace-nowrap tabular-nums"
                            >
                                <template v-if="group.median_unit_price_rp !== null">
                                    <span class="font-medium text-content">
                                        {{ formatRupiah(group.median_unit_price_rp) }}
                                    </span>
                                    <span v-if="group.median_unit" class="text-sm text-content-secondary">
                                        / {{ group.median_unit }}
                                    </span>
                                </template>
                                <span v-else class="text-sm text-content-secondary">
                                    {{ pemda.queue.medianUnavailable }}
                                </span>
                            </td>

                            <td :data-label="pemda.queue.columns.action" class="px-4 py-3 text-right whitespace-nowrap">
                                <Button
                                    v-if="tab === 'open' && can_write"
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    @click="openCreateFromGroup(group)"
                                >
                                    {{ pemda.queue.createStandardAction }}
                                </Button>
                                <Badge v-else-if="tab === 'covered'" color="positive">
                                    {{ pemda.queue.coveredBadge }}
                                </Badge>
                                <span v-else class="text-sm text-content-secondary">—</span>
                            </td>
                        </tr>
                    </Table>
                </Card>
            </div>
        </div>

        <!-- Dialog Buat Acuan Harga dari Antrean -->
        <Dialog :open="activeGroup !== null" :title="pemda.queue.createDialog.title" @close="closeCreateDialog">
            <form
                v-if="activeGroup"
                id="pemda-queue-create-form"
                class="space-y-4"
                @submit.prevent="submitCreateFromQueue"
            >
                <p class="text-sm text-content-secondary">
                    {{ pemda.queue.createDialog.subtitle(activeGroup.sample_name, activeGroup.village_count) }}
                </p>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="queue-std-code" class="text-sm font-medium text-content">
                            {{ pemda.standards.form.codeLabel }}
                        </label>
                        <input
                            id="queue-std-code"
                            v-model="createForm.code"
                            type="text"
                            required
                            :placeholder="pemda.standards.form.codePlaceholder"
                            class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                        />
                        <p v-if="createForm.errors.code" class="text-sm text-negative">
                            {{ createForm.errors.code }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="queue-std-unit" class="text-sm font-medium text-content">
                            {{ pemda.standards.form.unitLabel }}
                        </label>
                        <input
                            id="queue-std-unit"
                            v-model="createForm.unit"
                            type="text"
                            required
                            :placeholder="pemda.standards.form.unitPlaceholder"
                            class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                        />
                        <p v-if="createForm.errors.unit" class="text-sm text-negative">
                            {{ createForm.errors.unit }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="queue-std-name" class="text-sm font-medium text-content">
                        {{ pemda.standards.form.nameLabel }}
                    </label>
                    <input
                        id="queue-std-name"
                        v-model="createForm.name"
                        type="text"
                        required
                        :placeholder="pemda.standards.form.namePlaceholder"
                        class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                    />
                    <p v-if="createForm.errors.name" class="text-sm text-negative">
                        {{ createForm.errors.name }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="queue-std-price" class="text-sm font-medium text-content">
                        {{ pemda.standards.form.priceLabel }}
                    </label>
                    <input
                        id="queue-std-price"
                        v-model="createForm.price_rp"
                        type="number"
                        min="1"
                        step="1"
                        required
                        :placeholder="pemda.standards.form.pricePlaceholder"
                        class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content tabular-nums placeholder:text-content-tertiary"
                    />
                    <p v-if="createForm.errors.price_rp" class="text-sm text-negative">
                        {{ createForm.errors.price_rp }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="queue-std-source" class="text-sm font-medium text-content">
                        {{ pemda.standards.form.sourceRefLabel }}
                    </label>
                    <input
                        id="queue-std-source"
                        v-model="createForm.source_ref"
                        type="text"
                        required
                        :placeholder="pemda.standards.form.sourceRefPlaceholder"
                        class="h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                    />
                    <p v-if="createForm.errors.source_ref" class="text-sm text-negative">
                        {{ createForm.errors.source_ref }}
                    </p>
                </div>
            </form>

            <template #actions>
                <Button type="button" variant="secondary" @click="closeCreateDialog">
                    {{ pemda.standards.form.cancel }}
                </Button>
                <Button type="submit" form="pemda-queue-create-form" variant="primary" :loading="createForm.processing">
                    {{ createForm.processing ? pemda.standards.form.saving : pemda.standards.form.saveCreate }}
                </Button>
            </template>
        </Dialog>
    </AppLayout>
</template>
