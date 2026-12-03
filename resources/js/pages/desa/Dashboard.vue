<script setup lang="ts">
// Ringkasan desa (/desa). docs/DESIGN.md §§7-10 & §14.
// Structure: AppLayout + PageHeader ("Ringkasan" + purpose sentence) + 4 StatCards +
// main 12-col row (ChartCard bar col-span-8 + ChartCard donut col-span-4 with ProgressList) +
// bottom 2-col row (ListCard "Proyek perlu perhatian" + TableCard "Aktivitas terbaru").
// Single primary button on the screen ("Unggah RAB"). All copy from lib/labels.ts, formats from lib/format.ts.

import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import ChartCard, { type BarDatum, type DonutSegment } from '@/components/ui/dashboard/ChartCard.vue';
import ListCard, { type ListCardItem } from '@/components/ui/dashboard/ListCard.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import ProgressList, { type ProgressListItem } from '@/components/ui/dashboard/ProgressList.vue';
import StatCard from '@/components/ui/dashboard/StatCard.vue';
import TableCard, { type TableCardColumn } from '@/components/ui/dashboard/TableCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatNumber } from '@/lib/format';
import { auditStatus, desaSummary, projectType } from '@/lib/labels';

interface InProgressAuditItem {
    id: number;
    status: string;
    source: string;
    file_name: string;
    written_total_rp: number | null;
    items_count: number;
    needs_check_count: number;
    read_ms?: number | null;
    error_code?: string | null;
    created_at: string | null;
}

interface AiReaderConfig {
    driver: string;
    provider: string;
    model: string;
    is_ai_active: boolean;
    sample_available: boolean;
}

interface ProjectItem {
    id: number;
    slug: string;
    name: string;
    type: string;
    fund_source: string;
    year: number;
    progress_pct: number;
    public_status: string;
    is_published: boolean;
    published_at: string | null;
    audit_id?: number | null;
    audit_status?: string | null;
    photos_count: number;
}

interface Props {
    village: {
        id: number;
        name: string;
        slug: string;
        regency: string;
    };
    // eslint-disable-next-line vue/prop-name-casing
    ai_reader?: AiReaderConfig;
    stats: {
        total_projects: number;
        published_projects: number;
        draft_projects: number;
        pending_reports: number;
        audits_reading?: number;
        audits_needs_review: number;
        audits_ready?: number;
        audits_read_failed: number;
    };
    // eslint-disable-next-line vue/prop-name-casing
    in_progress_audits?: InProgressAuditItem[];
    projects: ProjectItem[];
}

const props = defineProps<Props>();

const searchQuery = ref('');
const selectedPeriod = ref('all');
const chartSegment = ref('all');

// Keep polling lightweight while any RAB document is still being read in the background.
const hasReadingAudits = computed(
    () =>
        (props.stats.audits_reading ?? 0) > 0 ||
        (props.in_progress_audits?.some((a) => a.status === 'reading') ?? false),
);

let pollTimer: ReturnType<typeof setInterval> | null = null;
const pollSeconds = ref(0);

function stopPolling(): void {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

function startPolling(): void {
    if (pollTimer) {
        return;
    }
    pollSeconds.value = 0;
    pollTimer = setInterval(() => {
        pollSeconds.value += 2;
        if (!hasReadingAudits.value || pollSeconds.value >= 180) {
            stopPolling();
            return;
        }
        router.reload({ only: ['stats', 'in_progress_audits'] });
    }, 2000);
}

watch(
    hasReadingAudits,
    (reading) => {
        if (reading) {
            startPolling();
        } else {
            stopPolling();
        }
    },
    { immediate: true },
);

onUnmounted(() => {
    stopPolling();
});

const filteredProjects = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.projects.filter((project) => {
        if (selectedPeriod.value !== 'all' && String(project.year) !== selectedPeriod.value) {
            return false;
        }
        if (q !== '') {
            const typeLabel = projectTypeLabel(project.type).toLowerCase();
            return (
                project.name.toLowerCase().includes(q) ||
                project.fund_source.toLowerCase().includes(q) ||
                typeLabel.includes(q)
            );
        }
        return true;
    });
});

const inReviewProjectsCount = computed(
    () => props.projects.filter((project) => project.public_status === 'in_review').length,
);

const totalAuditsInProgress = computed(() => props.in_progress_audits?.length ?? 0);

function projectTypeLabel(type: string): string {
    return projectType[type as keyof typeof projectType] ?? type;
}

// Bar chart: projects grouped by ProjectType (ready/published vs needs check/draft), max 2 series.
const barSeries = [
    { key: 'ready', label: desaSummary.charts.statusSeriesReady, color: 'primary' as const },
    { key: 'pending', label: desaSummary.charts.statusSeriesPending, color: 'stroke' as const },
];

const visibleBarSeries = computed(() => {
    if (chartSegment.value === 'ready') {
        return barSeries.filter((s) => s.key === 'ready');
    }
    if (chartSegment.value === 'pending') {
        return barSeries.filter((s) => s.key === 'pending');
    }
    return barSeries;
});

const barChartData = computed<BarDatum[]>(() => {
    const buckets = new Map<string, { label: string; ready: number; pending: number }>();

    for (const project of filteredProjects.value) {
        const key = project.type || 'lainnya';
        const existing = buckets.get(key) ?? {
            label: projectTypeLabel(key),
            ready: 0,
            pending: 0,
        };
        if (project.is_published && project.public_status !== 'in_review') {
            existing.ready += 1;
        } else {
            existing.pending += 1;
        }
        buckets.set(key, existing);
    }

    return Array.from(buckets.values()).map((bucket) => ({
        label: bucket.label,
        values: { ready: bucket.ready, pending: bucket.pending },
    }));
});

// Donut chart: price-check & publication readiness breakdown.
const readyOrPublishedCount = computed(() => props.stats.published_projects + (props.stats.audits_ready ?? 0));
const needsCheckTotal = computed(() => props.stats.audits_needs_review + props.stats.audits_read_failed);
const draftOrReadingTotal = computed(() => props.stats.draft_projects + (props.stats.audits_reading ?? 0));

const donutSegments = computed<DonutSegment[]>(() => {
    const segments: DonutSegment[] = [
        {
            label: desaSummary.charts.complianceReady,
            value: readyOrPublishedCount.value,
            valueLabel: formatNumber(readyOrPublishedCount.value),
            color: 'primary',
        },
        {
            label: desaSummary.charts.complianceNeedsCheck,
            value: needsCheckTotal.value,
            valueLabel: formatNumber(needsCheckTotal.value),
            color: 'warning',
        },
        {
            label: desaSummary.charts.complianceDraft,
            value: draftOrReadingTotal.value,
            valueLabel: formatNumber(draftOrReadingTotal.value),
            color: 'muted',
        },
    ];
    return segments.some((s) => s.value > 0) ? segments : [];
});

// ProgressList inside the donut card footer: share of projects by type.
const typeDistribution = computed<ProgressListItem[]>(() => {
    const total = filteredProjects.value.length;
    if (total === 0) {
        return [];
    }
    const counts = new Map<string, number>();
    for (const p of filteredProjects.value) {
        counts.set(p.type, (counts.get(p.type) ?? 0) + 1);
    }
    return Array.from(counts.entries()).map(([key, count]) => ({
        label: projectTypeLabel(key),
        percent: (count / total) * 100,
        valueLabel: `${Math.round((count / total) * 100)}%`,
        tone: 'primary',
    }));
});

function isTechnicalFileName(name: string): boolean {
    const trimmed = name.trim();
    if (trimmed === '') {
        return true;
    }
    return /\.(pdf|png|jpe?g|webp|xlsx?|csv)$/i.test(trimmed) || /^[a-z0-9_-]{12,}$/i.test(trimmed);
}

// ListCard: projects & audits needing attention ONLY (read_failed, needs_review, in_review; §8.5).
const attentionItems = computed<ListCardItem[]>(() => {
    const items: ListCardItem[] = [];
    const projectByAuditId = new Map<number, ProjectItem>();
    for (const p of props.projects) {
        if (p.audit_id) {
            projectByAuditId.set(p.audit_id, p);
        }
    }

    for (const audit of props.in_progress_audits ?? []) {
        if (audit.status !== 'needs_review' && audit.status !== 'read_failed') {
            continue;
        }

        const linkedProject = projectByAuditId.get(audit.id);
        const title = linkedProject?.name
            ? linkedProject.name
            : isTechnicalFileName(audit.file_name)
              ? desaSummary.attention.unnamedDocument
              : audit.file_name;

        const badgeColor = audit.status === 'read_failed' ? 'negative' : 'warning';
        const badgeLabel = auditStatus[audit.status as keyof typeof auditStatus] ?? auditStatus.needs_review;

        const detail =
            audit.status === 'read_failed'
                ? desaSummary.attention.readFailedMeta
                : desaSummary.attention.needsCheckMeta(audit.needs_check_count);
        const subtitle = linkedProject?.name ? detail : `${detail} · ${audit.file_name}`;

        items.push({
            id: `audit-${audit.id}`,
            title,
            subtitle,
            href: `/audits/${audit.id}`,
            badgeLabel,
            badgeColor,
        });
    }

    for (const project of props.projects) {
        if (project.public_status === 'in_review') {
            items.push({
                id: `project-${project.id}`,
                title: project.name,
                subtitle: `${projectTypeLabel(project.type)} · ${desaSummary.attention.inReviewMeta}`,
                href: `/desa/projects/${project.id}`,
                badgeLabel: desaSummary.attention.inReviewBadge,
                badgeColor: 'warning',
            });
        }
    }

    return items;
});

// TableCard: recent activity — max 4 columns, zero horizontal scroll (§8.6 & §8.11).
const activityColumns: TableCardColumn[] = [
    { key: 'project', label: desaSummary.activity.columns.project },
    { key: 'progress', label: desaSummary.activity.columns.progress, align: 'right' },
    { key: 'status', label: desaSummary.activity.columns.status },
    { key: 'action', label: desaSummary.activity.columns.action, align: 'right' },
];

const recentProjects = computed(() => filteredProjects.value.slice(0, 6));

const isFilteredEmpty = computed(() => props.projects.length > 0 && recentProjects.value.length === 0);

function projectStatusBadge(project: ProjectItem): {
    label: string;
    color: 'positive' | 'warning' | 'info' | 'neutral';
} {
    if (project.public_status === 'in_review') {
        return { label: desaSummary.activity.inReviewBadge, color: 'warning' };
    }
    if (project.public_status === 'reviewed') {
        return { label: desaSummary.activity.reviewedBadge, color: 'info' };
    }
    if (project.is_published) {
        return { label: desaSummary.activity.publishedBadge, color: 'positive' };
    }
    return { label: desaSummary.activity.draftBadge, color: 'neutral' };
}

function resetFilters(): void {
    searchQuery.value = '';
    selectedPeriod.value = 'all';
    chartSegment.value = 'all';
}
</script>

<template>
    <AppLayout
        v-model:search="searchQuery"
        v-model:period="selectedPeriod"
        active-nav="dashboard"
        :village-name="village.name"
        :village-slug="village.slug"
        :regency="village.regency"
        :unread-notifications="stats.pending_reports"
        @filter="resetFilters"
    >
        <Head :title="`${desaSummary.title} · ${village.name}`" />

        <!-- PageHeader: H1 "Ringkasan" + kalimat fungsi (§9.2) + satu tombol primary -->
        <PageHeader :title="desaSummary.title" :description="desaSummary.description">
            <template #actions>
                <Button :href="`/d/${village.slug}`" variant="secondary">
                    {{ desaSummary.viewPublicAction }}
                </Button>
                <Button href="/audits/create" variant="primary">
                    {{ desaSummary.uploadRabAction }}
                </Button>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-6">
            <!-- Baris KPI: 4 StatCard (§7.4 & §8.1) -->
            <section
                aria-label="Ringkasan angka utama"
                class="grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-6"
            >
                <StatCard
                    :label="desaSummary.kpi.totalProjects"
                    :value="formatNumber(stats.total_projects)"
                    :comparison="
                        desaSummary.kpi.totalProjectsComparison(stats.published_projects, stats.draft_projects)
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
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                            />
                        </svg>
                    </template>
                </StatCard>

                <StatCard
                    :label="desaSummary.kpi.needsCheck"
                    :value="formatNumber(stats.audits_needs_review)"
                    :comparison="desaSummary.kpi.needsCheckComparison(totalAuditsInProgress)"
                    :delta="
                        stats.audits_needs_review > 0
                            ? { value: desaSummary.kpi.needsAttentionChip, direction: 'up', tone: 'negative' }
                            : { value: desaSummary.kpi.allClearChip, direction: 'down', tone: 'positive' }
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
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            />
                        </svg>
                    </template>
                </StatCard>

                <StatCard
                    :label="desaSummary.kpi.inReview"
                    :value="formatNumber(inReviewProjectsCount)"
                    :comparison="desaSummary.kpi.inReviewComparison(stats.published_projects)"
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

                <StatCard
                    :label="desaSummary.kpi.newReports"
                    :value="formatNumber(stats.pending_reports)"
                    :comparison="desaSummary.kpi.newReportsComparison"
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
                                d="M7 8h10M7 12h6m-9 8l3.5-3H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v14z"
                            />
                        </svg>
                    </template>
                </StatCard>
            </section>

            <!-- Baris utama: ChartCard batang (xl:col-span-8) + ChartCard donut (xl:col-span-4) (§7.4 & §8.3) -->
            <section aria-label="Grafik pemeriksaan harga" class="grid grid-cols-1 items-stretch gap-6 xl:grid-cols-12">
                <div class="xl:col-span-8">
                    <ChartCard
                        type="bar"
                        :title="desaSummary.charts.statusTitle"
                        :subtitle="desaSummary.charts.statusSubtitle"
                        :series="visibleBarSeries"
                        :bar-data="barChartData"
                        :segments="[...desaSummary.charts.statusSegments]"
                        :active-segment="chartSegment"
                        :summary-label="desaSummary.charts.statusSummaryLabel"
                        :summary-value="formatNumber(filteredProjects.length)"
                        @update:active-segment="chartSegment = $event"
                    />
                </div>

                <div class="xl:col-span-4">
                    <ChartCard
                        type="donut"
                        :title="desaSummary.charts.complianceTitle"
                        :subtitle="desaSummary.charts.complianceSubtitle"
                        :donut-segments="donutSegments"
                        :donut-center-label="desaSummary.charts.complianceCenterLabel"
                    >
                        <template #footer>
                            <ProgressList :items="typeDistribution" />
                        </template>
                    </ChartCard>
                </div>
            </section>

            <!-- Baris bawah: ListCard proyek perlu perhatian + TableCard aktivitas terbaru (§7.4, §8.5, §8.6) -->
            <section
                id="daftar-proyek"
                aria-label="Daftar kerja desa"
                class="grid grid-cols-1 items-stretch gap-6 lg:grid-cols-2"
            >
                <ListCard
                    :title="desaSummary.attention.title"
                    :subtitle="desaSummary.attention.subtitle"
                    :items="attentionItems"
                    :max-items="5"
                    view-all-href="/audits/create"
                    :view-all-label="desaSummary.attention.viewAll"
                    :empty-title="desaSummary.attention.emptyTitle"
                    :empty-description="desaSummary.attention.emptyDescription"
                />

                <TableCard
                    :title="desaSummary.activity.title"
                    :subtitle="desaSummary.activity.subtitle"
                    :columns="activityColumns"
                    :caption="desaSummary.activity.caption"
                    :is-empty="recentProjects.length === 0"
                    :empty-title="
                        isFilteredEmpty ? desaSummary.activity.emptyFilteredTitle : desaSummary.activity.emptyTitle
                    "
                    :empty-description="
                        isFilteredEmpty
                            ? desaSummary.activity.emptyFilteredDescription
                            : desaSummary.activity.emptyDescription
                    "
                    :view-all-href="`/d/${village.slug}`"
                    :view-all-label="desaSummary.activity.viewAll"
                >
                    <template v-if="isFilteredEmpty" #emptyAction>
                        <Button type="button" variant="secondary" size="sm" @click="resetFilters">
                            {{ desaSummary.activity.clearFilter }}
                        </Button>
                    </template>

                    <tr v-for="project in recentProjects" :key="project.id">
                        <td :data-label="desaSummary.activity.columns.project" class="max-w-0 px-3 py-3">
                            <p class="truncate font-medium text-content">{{ project.name }}</p>
                            <p class="truncate text-sm text-content-secondary">
                                {{ project.fund_source }}
                                <template v-if="project.published_at">
                                    · {{ formatDate(project.published_at) }}
                                </template>
                            </p>
                        </td>
                        <td
                            :data-label="desaSummary.activity.columns.progress"
                            class="px-3 py-3 text-right font-medium whitespace-nowrap text-content tabular-nums"
                        >
                            {{ formatNumber(project.progress_pct) }}%
                        </td>
                        <td :data-label="desaSummary.activity.columns.status" class="px-3 py-3 whitespace-nowrap">
                            <Badge :color="projectStatusBadge(project).color">
                                {{ projectStatusBadge(project).label }}
                            </Badge>
                        </td>
                        <td
                            :data-label="desaSummary.activity.columns.action"
                            class="px-3 py-3 text-right whitespace-nowrap"
                        >
                            <Link
                                :href="`/desa/projects/${project.id}`"
                                class="text-sm font-medium whitespace-nowrap text-primary transition-colors hover:text-primary-hover"
                            >
                                {{ desaSummary.activity.manageAction }}
                            </Link>
                        </td>
                    </tr>
                </TableCard>
            </section>
        </div>
    </AppLayout>
</template>
