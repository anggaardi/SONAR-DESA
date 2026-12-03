<script setup lang="ts">
// Halaman Rekap Kabupaten (/pemda). PRD-Fitur-Pemda S5 & docs/DESIGN.md §§7-10.
// - AppLayout (active-nav="pemda-recap"), PageHeader dengan pemilih tahun anggaran & 1 tombol primary.
// - 4 StatCard KPI kabupaten, ringkasan per kecamatan yang dapat diklik untuk menyaring tabel desa,
//   serta tabel desa responsif (stack-on-mobile) dengan tautan langsung ke halaman publik desa.

import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/dashboard/CardHeader.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import StatCard from '@/components/ui/dashboard/StatCard.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Table from '@/components/ui/Table.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatNumber } from '@/lib/format';
import { pemda } from '@/lib/labels';
import type { RecapProps } from '@/types/pemda';

type VillageFilterKey = 'all' | 'attention' | 'unpublished';

const props = defineProps<RecapProps>();

const selectedDistrict = ref<string>('all');
const villageFilter = ref<VillageFilterKey>('all');
const searchQuery = ref('');

const villageFilterTabs: { key: VillageFilterKey; label: string }[] = [
    { key: 'all', label: pemda.recap.filterAll },
    { key: 'attention', label: pemda.recap.filterAttention },
    { key: 'unpublished', label: pemda.recap.filterUnpublished },
];

const villageColumns = [
    { key: 'village', label: pemda.recap.villagesColumns.village },
    { key: 'published', label: pemda.recap.villagesColumns.published },
    { key: 'priceNotes', label: pemda.recap.villagesColumns.priceNotes },
    { key: 'bpdStatus', label: pemda.recap.villagesColumns.bpdStatus },
    { key: 'action', label: pemda.recap.villagesColumns.action, align: 'right' as const },
];

function changeYear(event: Event): void {
    const nextYear = Number((event.target as HTMLSelectElement).value);
    if (!Number.isFinite(nextYear) || nextYear === props.year) {
        return;
    }
    router.get('/pemda', { year: nextYear }, { preserveScroll: true });
}

function toggleDistrict(districtName: string): void {
    selectedDistrict.value = selectedDistrict.value === districtName ? 'all' : districtName;
}

function resetFilters(): void {
    selectedDistrict.value = 'all';
    villageFilter.value = 'all';
    searchQuery.value = '';
}

const filteredVillages = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.villages.filter((village) => {
        if (selectedDistrict.value !== 'all' && (village.district ?? '') !== selectedDistrict.value) {
            return false;
        }
        if (
            villageFilter.value === 'attention' &&
            village.items_above_standard === 0 &&
            village.items_no_reference === 0 &&
            village.projects_in_review === 0
        ) {
            return false;
        }
        if (villageFilter.value === 'unpublished' && village.projects_published > 0) {
            return false;
        }
        if (q !== '') {
            const haystack = `${village.name} ${village.district ?? ''}`.toLowerCase();
            return haystack.includes(q);
        }
        return true;
    });
});

const isFilteredEmpty = computed(() => props.villages.length > 0 && filteredVillages.value.length === 0);
</script>

<template>
    <AppLayout active-nav="pemda-recap" :regency="regency" :show-topbar="false">
        <Head :title="`${pemda.recap.title} · Kab. ${regency}`" />

        <PageHeader :title="pemda.recap.title" :description="pemda.recap.description(regency, year)">
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <label for="pemda-recap-year" class="sr-only">{{ pemda.yearLabel }}</label>
                    <select
                        id="pemda-recap-year"
                        :value="year"
                        class="h-10 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium text-content tabular-nums"
                        @change="changeYear"
                    >
                        <option v-for="y in years" :key="y" :value="y">TA {{ y }}</option>
                    </select>

                    <Button :href="`/pemda/tanpa-acuan?year=${year}`" variant="secondary">
                        {{ pemda.recap.openQueueAction }}
                    </Button>

                    <Button :href="`/pemda/acuan?year=${year}`" variant="primary">
                        {{ pemda.recap.openStandardsAction }}
                    </Button>
                </div>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-6">
            <Alert v-if="!can_write" color="info" :title="pemda.demoReadOnlyTitle">
                {{ pemda.demoReadOnlyBody }}
            </Alert>

            <!-- Baris KPI: 4 StatCard seragam (§8.1) -->
            <section
                aria-label="Ringkasan kabupaten"
                class="grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-6"
            >
                <StatCard
                    :label="pemda.recap.kpi.villagesPublished"
                    :value="`${formatNumber(summary.villages_with_published)} / ${formatNumber(summary.villages_total)}`"
                    :comparison="
                        pemda.recap.kpi.villagesPublishedComparison(
                            summary.villages_with_published,
                            summary.villages_total,
                        )
                    "
                >
                    <template #icon>
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.75"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"
                            />
                        </svg>
                    </template>
                </StatCard>

                <StatCard
                    :label="pemda.recap.kpi.aboveStandard"
                    :value="formatNumber(summary.items_above_standard)"
                    :comparison="pemda.recap.kpi.aboveStandardComparison"
                    :delta="
                        summary.items_above_standard > 0
                            ? { value: 'Perlu dicek', direction: 'none', tone: 'warning' }
                            : null
                    "
                >
                    <template #icon>
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.75"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 8v4m0 4h.01M4 19h16L12 4 4 19z"
                            />
                        </svg>
                    </template>
                </StatCard>

                <StatCard
                    :label="pemda.recap.kpi.noReference"
                    :value="formatNumber(summary.items_no_reference)"
                    :comparison="pemda.recap.kpi.noReferenceComparison"
                >
                    <template #icon>
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.75"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            />
                        </svg>
                    </template>
                </StatCard>

                <StatCard
                    :label="pemda.recap.kpi.inReview"
                    :value="formatNumber(summary.projects_in_review)"
                    :comparison="pemda.recap.kpi.inReviewComparison"
                >
                    <template #icon>
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.75"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                            />
                        </svg>
                    </template>
                </StatCard>
            </section>

            <!-- Ringkasan per Kecamatan -->
            <Card v-if="districts.length > 0" padding="app" class="flex flex-col gap-4">
                <CardHeader :title="pemda.recap.districtsTitle" :subtitle="pemda.recap.districtsSubtitle">
                    <template #controls>
                        <Button
                            v-if="selectedDistrict !== 'all'"
                            type="button"
                            variant="secondary"
                            size="sm"
                            @click="selectedDistrict = 'all'"
                        >
                            {{ pemda.recap.districtsAll }}
                        </Button>
                    </template>
                </CardHeader>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <button
                        v-for="dist in districts"
                        :key="dist.name"
                        type="button"
                        :aria-pressed="selectedDistrict === dist.name"
                        :class="[
                            'flex flex-col gap-2 rounded-lg border p-4 text-left transition-colors duration-150 motion-reduce:transition-none',
                            selectedDistrict === dist.name
                                ? 'border-primary bg-primary-subtle'
                                : 'border-stroke bg-surface hover:bg-surface-subtle',
                        ]"
                        @click="toggleDistrict(dist.name)"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span
                                :class="[
                                    'truncate text-sm font-semibold',
                                    selectedDistrict === dist.name ? 'text-primary' : 'text-content',
                                ]"
                            >
                                {{ dist.name }}
                            </span>
                            <span class="shrink-0 text-sm font-medium text-content-secondary tabular-nums">
                                {{ formatNumber(dist.villages_with_published) }}/{{ formatNumber(dist.villages_total) }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Badge v-if="dist.items_above_standard > 0" color="warning">
                                {{ pemda.recap.aboveStandardChip(dist.items_above_standard) }}
                            </Badge>
                            <Badge v-if="dist.projects_in_review > 0" color="info">
                                {{ pemda.recap.inReviewChip(dist.projects_in_review) }}
                            </Badge>
                            <Badge
                                v-if="dist.items_above_standard === 0 && dist.projects_in_review === 0"
                                color="neutral"
                            >
                                {{ pemda.recap.withinStandardChip }}
                            </Badge>
                        </div>
                    </button>
                </div>
            </Card>

            <!-- Daftar Desa -->
            <Card padding="app" class="flex flex-col gap-5">
                <CardHeader :title="pemda.recap.villagesTitle" :subtitle="pemda.recap.villagesSubtitle">
                    <template #controls>
                        <div class="no-scrollbar overflow-x-auto">
                            <div
                                class="inline-flex rounded-md border border-stroke bg-surface-subtle p-0.5"
                                role="group"
                                aria-label="Filter status desa"
                            >
                                <button
                                    v-for="tab in villageFilterTabs"
                                    :key="tab.key"
                                    type="button"
                                    :aria-pressed="villageFilter === tab.key"
                                    :class="[
                                        'h-8 rounded-md px-3 text-sm font-medium whitespace-nowrap transition-colors duration-150 motion-reduce:transition-none',
                                        villageFilter === tab.key
                                            ? 'bg-surface text-primary'
                                            : 'text-content-secondary hover:text-content',
                                    ]"
                                    @click="villageFilter = tab.key"
                                >
                                    {{ tab.label }}
                                </button>
                            </div>
                        </div>
                    </template>
                </CardHeader>

                <div class="relative w-full max-w-md">
                    <label for="pemda-village-search" class="sr-only">{{ pemda.recap.searchPlaceholder }}</label>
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
                        id="pemda-village-search"
                        v-model="searchQuery"
                        type="search"
                        :placeholder="pemda.recap.searchPlaceholder"
                        class="h-10 w-full rounded-md border border-stroke-strong bg-surface pr-3 pl-9 text-sm text-content placeholder:text-content-tertiary"
                    />
                </div>

                <EmptyState
                    v-if="villages.length === 0"
                    :title="pemda.recap.emptyVillagesTitle"
                    :description="pemda.recap.emptyVillagesDescription"
                    illustration="plang-empty"
                />

                <EmptyState
                    v-else-if="isFilteredEmpty"
                    :title="pemda.recap.emptyFilteredTitle"
                    :description="pemda.recap.emptyFilteredDescription"
                    illustration="search-empty"
                >
                    <Button type="button" variant="secondary" @click="resetFilters">
                        {{ pemda.recap.resetFilter }}
                    </Button>
                </EmptyState>

                <Table v-else :columns="villageColumns" :caption="pemda.recap.villagesTitle" stack-on-mobile>
                    <tr
                        v-for="village in filteredVillages"
                        :key="village.id"
                        :data-highlight="village.items_above_standard > 0 ? 'true' : undefined"
                    >
                        <td :data-label="pemda.recap.villagesColumns.village" class="px-4 py-3">
                            <p class="font-medium text-content">{{ village.name }}</p>
                            <p v-if="village.district" class="text-sm text-content-secondary">
                                Kec. {{ village.district }}
                            </p>
                        </td>

                        <td :data-label="pemda.recap.villagesColumns.published" class="px-4 py-3 whitespace-nowrap">
                            <Badge :color="village.projects_published > 0 ? 'positive' : 'neutral'">
                                {{
                                    village.projects_published > 0
                                        ? pemda.recap.publishedBadge(village.projects_published)
                                        : pemda.recap.unpublishedBadge
                                }}
                            </Badge>
                        </td>

                        <td :data-label="pemda.recap.villagesColumns.priceNotes" class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <Badge v-if="village.items_above_standard > 0" color="warning">
                                    {{ pemda.recap.aboveStandardChip(village.items_above_standard) }}
                                </Badge>
                                <Badge v-if="village.items_no_reference > 0" color="neutral">
                                    {{ pemda.recap.noReferenceChip(village.items_no_reference) }}
                                </Badge>
                                <Badge
                                    v-if="
                                        village.projects_published > 0 &&
                                        village.items_above_standard === 0 &&
                                        village.items_no_reference === 0
                                    "
                                    color="positive"
                                >
                                    {{ pemda.recap.withinStandardChip }}
                                </Badge>
                                <span
                                    v-if="
                                        village.projects_published === 0 &&
                                        village.items_above_standard === 0 &&
                                        village.items_no_reference === 0
                                    "
                                    class="text-sm text-content-secondary"
                                >
                                    —
                                </span>
                            </div>
                        </td>

                        <td :data-label="pemda.recap.villagesColumns.bpdStatus" class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <Badge v-if="village.projects_in_review > 0" color="info">
                                    {{ pemda.recap.inReviewChip(village.projects_in_review) }}
                                </Badge>
                                <Badge v-if="village.valid_mismatch_reporters > 0" color="negative">
                                    {{ pemda.recap.mismatchReportersChip(village.valid_mismatch_reporters) }}
                                </Badge>
                                <span
                                    v-if="village.projects_in_review === 0 && village.valid_mismatch_reporters === 0"
                                    class="text-sm text-content-secondary"
                                >
                                    —
                                </span>
                            </div>
                        </td>

                        <td
                            :data-label="pemda.recap.villagesColumns.action"
                            class="px-4 py-3 text-right whitespace-nowrap"
                        >
                            <Link
                                :href="`/d/${village.slug}`"
                                class="text-sm font-medium whitespace-nowrap text-primary transition-colors duration-150 hover:text-primary-hover motion-reduce:transition-none"
                            >
                                {{ pemda.recap.openPublicVillage }}
                            </Link>
                        </td>
                    </tr>
                </Table>
            </Card>
        </div>
    </AppLayout>
</template>
