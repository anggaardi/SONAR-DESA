<script setup lang="ts">
// Halaman "Proyek" (/desa/projects). docs/DESIGN.md §§6, 9, 10.
// - PageHeader: H1 "Proyek" + kalimat fungsi (§9.2) + satu tombol primary "Tambah proyek".
// - Search + status filter + responsive Table (stackOnMobile) with Badge status & PriceLabel.
// - EmptyState (§9.3) for both no-projects and empty-search-results states.

import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PriceLabel from '@/components/ui/PriceLabel.vue';
import Table from '@/components/ui/Table.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatPercentAbove, formatRupiah } from '@/lib/format';
import { appNav, desaProjects, desaSummary, projectType } from '@/lib/labels';

type PriceLabelKey = 'within_standard' | 'above_standard' | 'needs_check' | 'no_reference';
type StatusFilterKey = 'all' | 'published' | 'draft' | 'in_review' | 'reviewed';

interface ProjectRow {
    id: number;
    slug: string;
    name: string;
    type: string;
    fund_source: string;
    year: number;
    progress_pct: number;
    public_status: 'none' | 'in_review' | 'reviewed';
    is_published: boolean;
    published_at: string | null;
    total_rp: number;
    price_label: PriceLabelKey;
    max_over_pct: number | null;
}

interface Props {
    village: {
        id: number;
        name: string;
        slug: string;
        regency: string;
    };
    projects: ProjectRow[];
}

const props = defineProps<Props>();

const searchQuery = ref('');
const selectedPeriod = ref('all');
const statusFilter = ref<StatusFilterKey>('all');

const filterOptions: { key: StatusFilterKey; label: string }[] = [
    { key: 'all', label: desaProjects.filters.all },
    { key: 'published', label: desaProjects.filters.published },
    { key: 'draft', label: desaProjects.filters.draft },
    { key: 'in_review', label: desaProjects.filters.in_review },
    { key: 'reviewed', label: desaProjects.filters.reviewed },
];

const tableColumns = [
    { key: 'project', label: desaProjects.columns.project },
    { key: 'budget', label: desaProjects.columns.budget, align: 'right' as const },
    { key: 'priceCheck', label: desaProjects.columns.priceCheck },
    { key: 'status', label: desaProjects.columns.status },
    { key: 'action', label: desaProjects.columns.action, align: 'right' as const },
];

function projectTypeLabel(type: string): string {
    return projectType[type as keyof typeof projectType] ?? type;
}

const filteredProjects = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.projects.filter((project) => {
        if (selectedPeriod.value !== 'all' && String(project.year) !== selectedPeriod.value) {
            return false;
        }
        if (statusFilter.value === 'published' && !project.is_published) {
            return false;
        }
        if (statusFilter.value === 'draft' && project.is_published) {
            return false;
        }
        if (statusFilter.value === 'in_review' && project.public_status !== 'in_review') {
            return false;
        }
        if (statusFilter.value === 'reviewed' && project.public_status !== 'reviewed') {
            return false;
        }
        if (q !== '') {
            return (
                project.name.toLowerCase().includes(q) ||
                project.fund_source.toLowerCase().includes(q) ||
                projectTypeLabel(project.type).toLowerCase().includes(q)
            );
        }
        return true;
    });
});

const isFilteredEmpty = computed(() => props.projects.length > 0 && filteredProjects.value.length === 0);

function statusBadge(project: ProjectRow): { label: string; color: 'positive' | 'warning' | 'info' | 'neutral' } {
    if (project.public_status === 'in_review') {
        return { label: desaProjects.filters.in_review, color: 'warning' };
    }
    if (project.public_status === 'reviewed') {
        return { label: desaProjects.filters.reviewed, color: 'info' };
    }
    if (project.is_published) {
        return { label: desaProjects.filters.published, color: 'positive' };
    }
    return { label: desaProjects.filters.draft, color: 'neutral' };
}

function resetFilters(): void {
    searchQuery.value = '';
    selectedPeriod.value = 'all';
    statusFilter.value = 'all';
}
</script>

<template>
    <AppLayout
        v-model:search="searchQuery"
        v-model:period="selectedPeriod"
        active-nav="projects"
        :village-name="village.name"
        :village-slug="village.slug"
        :regency="village.regency"
        @filter="resetFilters"
    >
        <Head :title="`${desaProjects.title} · ${village.name}`" />

        <PageHeader
            :title="desaProjects.title"
            :description="desaProjects.description"
            :breadcrumbs="[{ label: appNav.items.summary, href: '/desa' }, { label: desaProjects.title }]"
        >
            <template #actions>
                <Button href="/audits/create" variant="primary">
                    {{ desaProjects.addAction }}
                </Button>
            </template>
        </PageHeader>

        <Card padding="app" class="flex flex-col gap-6">
            <!-- Pencarian + filter status -->
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="relative w-full max-w-md">
                    <label for="projects-search" class="sr-only">
                        {{ desaProjects.searchLabel }}
                    </label>
                    <svg
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-content-tertiary"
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
                        id="projects-search"
                        v-model="searchQuery"
                        type="search"
                        :placeholder="desaProjects.searchPlaceholder"
                        class="h-11 w-full rounded-md border border-stroke-strong bg-surface pr-3 pl-9 text-sm text-content placeholder:text-content-tertiary md:h-10"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status proyek">
                    <button
                        v-for="opt in filterOptions"
                        :key="opt.key"
                        type="button"
                        :aria-pressed="statusFilter === opt.key"
                        :class="[
                            'h-10 rounded-md border px-3 text-sm font-medium transition-colors',
                            statusFilter === opt.key
                                ? 'border-primary bg-primary-subtle text-primary'
                                : 'border-stroke bg-surface text-content-secondary hover:bg-surface-muted hover:text-content',
                        ]"
                        @click="statusFilter = opt.key"
                    >
                        {{ opt.label }}
                    </button>
                </div>
            </div>

            <!-- EmptyState (§9.3) -->
            <EmptyState
                v-if="projects.length === 0"
                :title="desaProjects.empty.title"
                :description="desaProjects.empty.description"
                illustration="plang-empty"
            >
                <Button href="/audits/create" variant="secondary">
                    {{ desaProjects.empty.action }}
                </Button>
            </EmptyState>

            <EmptyState
                v-else-if="isFilteredEmpty"
                :title="desaProjects.emptyFiltered.title"
                :description="desaProjects.emptyFiltered.description"
                illustration="search-empty"
            >
                <Button type="button" variant="secondary" @click="resetFilters">
                    {{ desaProjects.emptyFiltered.action }}
                </Button>
            </EmptyState>

            <!-- Tabel proyek (berubah jadi daftar kartu di HP via stack-on-mobile) -->
            <Table v-else :columns="tableColumns" :caption="desaProjects.tableCaption" stack-on-mobile>
                <tr
                    v-for="project in filteredProjects"
                    :key="project.id"
                    :data-highlight="project.price_label === 'needs_check' ? 'true' : undefined"
                >
                    <td :data-label="desaProjects.columns.project" class="px-4 py-3">
                        <p class="font-medium text-content">{{ project.name }}</p>
                        <p class="text-sm text-content-secondary">
                            {{ projectTypeLabel(project.type) }} &middot; {{ project.fund_source }}
                            <template v-if="project.published_at">
                                &middot; {{ desaSummary.activity.updatedPrefix }} {{ formatDate(project.published_at) }}
                            </template>
                        </p>
                    </td>
                    <td
                        :data-label="desaProjects.columns.budget"
                        class="px-4 py-3 text-right font-medium text-content tabular-nums"
                    >
                        {{ formatRupiah(project.total_rp) }}
                    </td>
                    <td :data-label="desaProjects.columns.priceCheck" class="px-4 py-3">
                        <PriceLabel
                            :label="project.price_label"
                            :percent-above="
                                project.price_label === 'above_standard' && project.max_over_pct
                                    ? formatPercentAbove(project.max_over_pct)
                                    : null
                            "
                        />
                    </td>
                    <td :data-label="desaProjects.columns.status" class="px-4 py-3">
                        <Badge :color="statusBadge(project).color">
                            {{ statusBadge(project).label }}
                        </Badge>
                    </td>
                    <td :data-label="desaProjects.columns.action" class="px-4 py-3 text-right">
                        <Link
                            :href="`/desa/projects/${project.id}`"
                            class="text-sm font-medium text-primary transition-colors hover:text-primary-hover"
                        >
                            {{ desaProjects.manageAction }}
                        </Link>
                    </td>
                </tr>
            </Table>
        </Card>
    </AppLayout>
</template>
