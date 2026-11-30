<script setup lang="ts">
// Halaman "Tinjauan BPD" (/bpd). docs/DESIGN.md §§6, 7, 8, 9, 10.
// - PageHeader: H1 "Tinjauan BPD" + kalimat fungsi (§9.2).
// - KPI antrean: 4 StatCards seragam (§8.1).
// - Table proyek dalam tinjauan (stack-on-mobile) dengan Badge status, PriceLabel, dan aksi "Beri catatan".
// - Panel temuan & form catatan resmi BPD + Dialog catatan lanjutan & riwayat perubahan (CCO).
// - Satu tombol primary di seluruh layar ("Beri catatan" submit).

import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/dashboard/CardHeader.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import StatCard from '@/components/ui/dashboard/StatCard.vue';
import Dialog from '@/components/ui/Dialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PriceLabel from '@/components/ui/PriceLabel.vue';
import SummaryList from '@/components/ui/SummaryList.vue';
import Table from '@/components/ui/Table.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatDateTime, formatNumber, formatPercentAbove, formatRupiah } from '@/lib/format';
import { bpdReview, publicStatus, reviewOutcome, type ReviewOutcome } from '@/lib/labels';

interface ProjectRow {
    id: number;
    slug: string;
    name: string;
    public_status: 'none' | 'in_review' | 'reviewed';
    in_review_since: string | null;
    above_standard_count: number;
    valid_mismatch_count: number;
    match_count: number;
    unread_count: number;
}

interface ReportSummaryItem {
    id: number;
    kind: 'mismatch' | 'match' | 'unmeasurable';
    superseded: boolean;
    invalid_reason: string | null;
    is_new: boolean;
}

interface AboveStandardItem {
    id: number;
    name: string;
    unit_price_rp: number | null;
    over_pct: number | null;
    explanation: string | null;
}

interface ProjectChangeRow {
    id: number;
    item_label: string;
    field: string;
    old_value: string;
    new_value: string;
    reason: string | null;
    changed_at: string;
}

interface FollowUpNote {
    id: number;
    note: string;
    created_at: string | null;
}

interface ClosedCycle {
    id: number;
    result: ReviewOutcome | null;
    note: string | null;
    closed_at: string | null;
    notes: FollowUpNote[];
}

interface SelectedProject {
    id: number;
    slug: string;
    name: string;
    public_status: 'none' | 'in_review' | 'reviewed';
    in_review_since: string | null;
    valid_mismatch_count?: number;
    public_url: string;
    document_url: string;
    above_standard_items?: AboveStandardItem[];
    changes?: ProjectChangeRow[];
    reports: ReportSummaryItem[];
    closed_cycles: ClosedCycle[];
}

type ProjectFilterKey = 'all' | 'in_review' | 'unread' | 'above_standard' | 'reviewed';

const props = defineProps<{
    village: { name: string; slug: string; regency?: string };
    projects: ProjectRow[];
    selectedProject: SelectedProject | null;
    threshold: number;
}>();

const projectSearch = ref('');
const projectFilter = ref<ProjectFilterKey>('all');
const selectedPeriod = ref('all');

const inReviewCount = computed(() => props.projects.filter((p) => p.public_status === 'in_review').length);
const totalUnreadReports = computed(() => props.projects.reduce((sum, p) => sum + p.unread_count, 0));
const totalAboveStandardItems = computed(() => props.projects.reduce((sum, p) => sum + p.above_standard_count, 0));

const filterOptions: { key: ProjectFilterKey; label: string }[] = [
    { key: 'all', label: bpdReview.filters.all },
    { key: 'in_review', label: bpdReview.filters.in_review },
    { key: 'unread', label: bpdReview.filters.unread },
    { key: 'above_standard', label: bpdReview.filters.above_standard },
    { key: 'reviewed', label: bpdReview.filters.reviewed },
];

const tableColumns = [
    { key: 'project', label: bpdReview.columns.project },
    { key: 'status', label: bpdReview.columns.status },
    { key: 'priceCheck', label: bpdReview.columns.priceCheck },
    { key: 'reports', label: bpdReview.columns.reports, align: 'right' as const },
    { key: 'action', label: bpdReview.columns.action, align: 'right' as const },
];

const filteredProjects = computed(() => {
    const query = projectSearch.value.trim().toLowerCase();

    return props.projects.filter((p) => {
        if (query !== '' && !p.name.toLowerCase().includes(query)) {
            return false;
        }
        if (projectFilter.value === 'in_review') {
            return p.public_status === 'in_review';
        }
        if (projectFilter.value === 'unread') {
            return p.unread_count > 0;
        }
        if (projectFilter.value === 'above_standard') {
            return p.above_standard_count > 0;
        }
        if (projectFilter.value === 'reviewed') {
            return p.public_status === 'reviewed';
        }
        return true;
    });
});

const isFilteredEmpty = computed(() => props.projects.length > 0 && filteredProjects.value.length === 0);

function statusBadge(project: ProjectRow): { label: string; color: 'warning' | 'info' | 'neutral' } {
    if (project.public_status === 'in_review') {
        return { label: bpdReview.statusInReview, color: 'warning' };
    }
    if (project.public_status === 'reviewed') {
        return { label: bpdReview.statusReviewed, color: 'info' };
    }
    return { label: bpdReview.statusNone, color: 'neutral' };
}

function selectProject(projectId: number): void {
    router.get('/bpd', { project: projectId }, { preserveState: true, preserveScroll: true });
}

function resetFilters(): void {
    projectSearch.value = '';
    projectFilter.value = 'all';
    selectedPeriod.value = 'all';
}

// Outcome form ("Beri catatan")
const outcomeForm = useForm<{
    result: ReviewOutcome;
    note: string;
}>({
    result: 'followed_up',
    note: '',
});

function submitOutcome(): void {
    if (!props.selectedProject) {
        return;
    }
    outcomeForm.post(`/bpd/projects/${props.selectedProject.id}/outcome`, {
        preserveScroll: true,
        onSuccess: () => {
            outcomeForm.reset('note');
        },
    });
}

// Follow-up note dialog
const followUpCycleId = ref<number | null>(null);
const followUpForm = useForm({ note: '' });

function openFollowUpDialog(cycleId: number): void {
    followUpCycleId.value = cycleId;
    followUpForm.reset();
    followUpForm.clearErrors();
}

function submitFollowUpNote(): void {
    if (!followUpCycleId.value) {
        return;
    }
    followUpForm.post(`/bpd/cycles/${followUpCycleId.value}/notes`, {
        preserveScroll: true,
        onSuccess: () => {
            followUpCycleId.value = null;
            followUpForm.reset();
        },
    });
}

// CCO changes dialog
const showCcoDialog = ref(false);

const selectedStatusNotice = computed(() => {
    const p = props.selectedProject;
    if (!p) {
        return null;
    }
    if (p.public_status === 'in_review' && p.in_review_since) {
        return { color: 'warning' as const, text: publicStatus.in_review(p.in_review_since) };
    }
    if (p.public_status === 'reviewed') {
        const latestResult = p.closed_cycles[0]?.result;
        return {
            color: 'info' as const,
            text: latestResult ? publicStatus.reviewed(latestResult) : bpdReview.statusReviewed,
        };
    }
    return null;
});
</script>

<template>
    <AppLayout
        v-model:search="projectSearch"
        v-model:period="selectedPeriod"
        active-nav="bpd-review"
        :village-name="village.name"
        :village-slug="village.slug"
        :regency="village.regency ?? ''"
        :unread-notifications="totalUnreadReports"
        @filter="resetFilters"
    >
        <Head :title="`${bpdReview.title} · ${village.name}`" />

        <PageHeader :title="bpdReview.title" :description="bpdReview.description">
            <template #actions>
                <Button href="/bpd/reports" variant="secondary">
                    {{ bpdReview.viewReportsAction }}
                </Button>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-6">
            <!-- Baris KPI antrean: 4 StatCard (§7.4 & §8.1) -->
            <section
                aria-label="Ringkasan antrean tinjauan BPD"
                class="grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-6"
            >
                <StatCard
                    :label="bpdReview.kpi.totalPublished"
                    :value="formatNumber(projects.length)"
                    :comparison="bpdReview.kpi.totalPublishedComparison"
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
                    :label="bpdReview.kpi.inReview"
                    :value="formatNumber(inReviewCount)"
                    :comparison="bpdReview.kpi.inReviewComparison(threshold)"
                    :delta="
                        inReviewCount > 0
                            ? { value: bpdReview.statusInReview, direction: 'up', tone: 'negative' }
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
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                            />
                        </svg>
                    </template>
                </StatCard>

                <StatCard
                    :label="bpdReview.kpi.unreadReports"
                    :value="formatNumber(totalUnreadReports)"
                    :comparison="bpdReview.kpi.unreadReportsComparison"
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

                <StatCard
                    :label="bpdReview.kpi.aboveStandard"
                    :value="formatNumber(totalAboveStandardItems)"
                    :comparison="bpdReview.kpi.aboveStandardComparison"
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
            </section>

            <!-- Antrean Table proyek dalam tinjauan -->
            <Card padding="app" class="flex flex-col gap-4">
                <CardHeader :title="bpdReview.tableTitle" :subtitle="bpdReview.tableSubtitle">
                    <template #controls>
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter antrean proyek">
                            <button
                                v-for="opt in filterOptions"
                                :key="opt.key"
                                type="button"
                                :aria-pressed="projectFilter === opt.key"
                                :class="[
                                    'h-8 rounded-md border px-2.5 text-sm font-medium transition-colors',
                                    projectFilter === opt.key
                                        ? 'border-primary bg-primary-subtle text-primary'
                                        : 'border-stroke bg-surface text-content-secondary hover:bg-surface-muted hover:text-content',
                                ]"
                                @click="projectFilter = opt.key"
                            >
                                {{ opt.label }}
                            </button>
                        </div>
                    </template>
                </CardHeader>

                <EmptyState
                    v-if="projects.length === 0"
                    :title="bpdReview.empty.title"
                    :description="bpdReview.empty.description"
                    illustration="plang-empty"
                />

                <EmptyState
                    v-else-if="isFilteredEmpty"
                    :title="bpdReview.emptyFiltered.title"
                    :description="bpdReview.emptyFiltered.description"
                    illustration="search-empty"
                >
                    <Button type="button" variant="secondary" @click="resetFilters">
                        {{ bpdReview.emptyFiltered.action }}
                    </Button>
                </EmptyState>

                <Table v-else :columns="tableColumns" :caption="bpdReview.tableCaption" stack-on-mobile>
                    <tr
                        v-for="project in filteredProjects"
                        :key="project.id"
                        :data-highlight="project.public_status === 'in_review' ? 'true' : undefined"
                    >
                        <td :data-label="bpdReview.columns.project" class="px-4 py-3">
                            <p class="font-medium text-content">{{ project.name }}</p>
                            <p v-if="project.in_review_since" class="text-sm text-content-secondary">
                                Sejak {{ formatDate(project.in_review_since) }}
                            </p>
                        </td>
                        <td :data-label="bpdReview.columns.status" class="px-4 py-3">
                            <Badge :color="statusBadge(project).color">
                                {{ statusBadge(project).label }}
                            </Badge>
                        </td>
                        <td :data-label="bpdReview.columns.priceCheck" class="px-4 py-3">
                            <PriceLabel
                                :label="project.above_standard_count > 0 ? 'above_standard' : 'within_standard'"
                                :percent-above="
                                    project.above_standard_count > 0 ? `${project.above_standard_count} item` : null
                                "
                            />
                        </td>
                        <td
                            :data-label="bpdReview.columns.reports"
                            class="px-4 py-3 text-right font-medium text-content tabular-nums"
                        >
                            {{ formatNumber(project.valid_mismatch_count) }} / {{ formatNumber(threshold) }}
                        </td>
                        <td :data-label="bpdReview.columns.action" class="px-4 py-3 text-right">
                            <Button type="button" variant="secondary" size="sm" @click="selectProject(project.id)">
                                {{
                                    selectedProject?.id === project.id
                                        ? bpdReview.selectedBadge
                                        : bpdReview.giveNoteAction
                                }}
                            </Button>
                        </td>
                    </tr>
                </Table>
            </Card>

            <!-- Panel Temuan & Form Catatan Resmi BPD untuk proyek terpilih -->
            <section
                v-if="selectedProject"
                aria-label="Detail temuan dan catatan BPD"
                class="grid grid-cols-1 items-stretch gap-6 lg:grid-cols-2"
            >
                <!-- Kiri: Temuan harga & tautan dokumen -->
                <Card padding="app" class="flex h-full flex-col gap-4">
                    <CardHeader :title="selectedProject.name" :subtitle="bpdReview.detail.findingsSubtitle" />

                    <Alert v-if="selectedStatusNotice" :color="selectedStatusNotice.color">
                        {{ selectedStatusNotice.text }}
                    </Alert>

                    <div class="flex flex-wrap gap-2">
                        <Button :href="selectedProject.public_url" variant="secondary" size="sm">
                            {{ bpdReview.detail.openPublic }}
                        </Button>
                        <Button :href="`/bpd/reports?project=${selectedProject.id}`" variant="secondary" size="sm">
                            {{ bpdReview.detail.openInbox }}
                        </Button>
                        <Button type="button" variant="secondary" size="sm" @click="showCcoDialog = true">
                            {{ bpdReview.detail.openCco }}
                        </Button>
                    </div>

                    <div class="border-t border-stroke pt-4">
                        <h3 class="text-sm font-medium text-content-secondary">
                            {{ bpdReview.detail.aboveStandardHeading }}
                        </h3>

                        <p
                            v-if="!selectedProject.above_standard_items?.length"
                            class="mt-2 text-sm text-content-secondary"
                        >
                            {{ bpdReview.detail.aboveStandardEmpty }}
                        </p>

                        <ul v-else class="mt-2 divide-y divide-stroke">
                            <li
                                v-for="item in selectedProject.above_standard_items"
                                :key="item.id"
                                class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-content">{{ item.name }}</p>
                                    <p v-if="item.explanation" class="text-sm text-content-secondary">
                                        {{ item.explanation }}
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span
                                        v-if="item.unit_price_rp !== null"
                                        class="text-sm font-medium text-content tabular-nums"
                                    >
                                        {{ formatRupiah(item.unit_price_rp) }}
                                    </span>
                                    <PriceLabel
                                        label="above_standard"
                                        :percent-above="
                                            item.over_pct !== null ? formatPercentAbove(item.over_pct) : null
                                        "
                                    />
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Arsip siklus tinjauan sebelumnya -->
                    <div v-if="selectedProject.closed_cycles.length > 0" class="mt-auto border-t border-stroke pt-4">
                        <h3 class="text-sm font-medium text-content-secondary">
                            {{ bpdReview.detail.historyHeading }}
                        </h3>
                        <ul class="mt-2 divide-y divide-stroke">
                            <li v-for="cycle in selectedProject.closed_cycles" :key="cycle.id" class="space-y-2 py-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <Badge color="info">
                                        {{ cycle.result ? reviewOutcome[cycle.result] : bpdReview.statusReviewed }}
                                    </Badge>
                                    <span v-if="cycle.closed_at" class="text-sm text-content-secondary">
                                        {{ formatDateTime(cycle.closed_at) }}
                                    </span>
                                </div>
                                <p v-if="cycle.note" class="text-sm text-content">{{ cycle.note }}</p>
                                <ul v-if="cycle.notes.length > 0" class="space-y-1 border-l-2 border-stroke pl-3">
                                    <li v-for="n in cycle.notes" :key="n.id" class="text-sm text-content-secondary">
                                        {{ n.note }}
                                    </li>
                                </ul>
                                <Button type="button" variant="ghost" size="sm" @click="openFollowUpDialog(cycle.id)">
                                    {{ bpdReview.detail.addFollowUpAction }}
                                </Button>
                            </li>
                        </ul>
                    </div>
                </Card>

                <!-- Kanan: Formulir "Beri catatan" (satu-satunya tombol primary di layar) -->
                <Card padding="app" class="flex h-full flex-col gap-4">
                    <CardHeader :title="bpdReview.detail.decisionHeading" :subtitle="bpdReview.detail.decisionNotice" />

                    <form class="flex flex-1 flex-col gap-4" @submit.prevent="submitOutcome">
                        <fieldset class="space-y-2">
                            <legend class="text-sm font-medium text-content">
                                {{ bpdReview.detail.outcomeLabel }}
                            </legend>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <label
                                    v-for="key in ['followed_up', 'no_mismatch'] as const"
                                    :key="key"
                                    :class="[
                                        'flex min-h-11 cursor-pointer items-center gap-3 rounded-md border px-3 py-2 text-sm font-medium transition-colors',
                                        outcomeForm.result === key
                                            ? 'border-primary bg-primary-subtle text-primary'
                                            : 'border-stroke-strong bg-surface text-content hover:bg-surface-muted',
                                    ]"
                                >
                                    <input
                                        v-model="outcomeForm.result"
                                        type="radio"
                                        name="result"
                                        :value="key"
                                        class="h-4 w-4 accent-primary"
                                    />
                                    <span>{{ reviewOutcome[key] }}</span>
                                </label>
                            </div>
                            <p v-if="outcomeForm.errors.result" class="text-sm text-negative">
                                {{ outcomeForm.errors.result }}
                            </p>
                        </fieldset>

                        <div class="flex flex-col gap-1.5">
                            <label for="bpd-outcome-note" class="text-sm font-medium text-content">
                                {{ bpdReview.detail.noteLabel }}
                            </label>
                            <textarea
                                id="bpd-outcome-note"
                                v-model="outcomeForm.note"
                                rows="4"
                                :placeholder="bpdReview.detail.notePlaceholder"
                                :aria-describedby="outcomeForm.errors.note ? 'bpd-outcome-note-error' : undefined"
                                :class="[
                                    'w-full rounded-md border bg-surface px-3 py-2.5 text-base text-content placeholder:text-content-tertiary',
                                    outcomeForm.errors.note ? 'border-negative-solid' : 'border-stroke-strong',
                                ]"
                            />
                            <p v-if="outcomeForm.errors.note" id="bpd-outcome-note-error" class="text-sm text-negative">
                                {{ outcomeForm.errors.note }}
                            </p>
                        </div>

                        <div class="mt-auto flex justify-end pt-2">
                            <Button type="submit" variant="primary" :loading="outcomeForm.processing">
                                {{
                                    outcomeForm.processing
                                        ? bpdReview.detail.submittingNote
                                        : bpdReview.detail.submitNote
                                }}
                            </Button>
                        </div>
                    </form>
                </Card>
            </section>
        </div>

        <!-- Dialog catatan lanjutan BPD -->
        <Dialog
            :open="followUpCycleId !== null"
            :title="bpdReview.detail.followUpDialogTitle"
            @close="followUpCycleId = null"
        >
            <form id="follow-up-form" class="space-y-3" @submit.prevent="submitFollowUpNote">
                <div class="flex flex-col gap-1.5">
                    <label for="follow-up-note" class="text-sm font-medium text-content">
                        {{ bpdReview.detail.followUpNoteLabel }}
                    </label>
                    <textarea
                        id="follow-up-note"
                        v-model="followUpForm.note"
                        rows="4"
                        :class="[
                            'w-full rounded-md border bg-surface px-3 py-2 text-base text-content',
                            followUpForm.errors.note ? 'border-negative-solid' : 'border-stroke-strong',
                        ]"
                    />
                    <p v-if="followUpForm.errors.note" class="text-sm text-negative">
                        {{ followUpForm.errors.note }}
                    </p>
                </div>
            </form>
            <template #actions>
                <Button type="button" variant="secondary" @click="followUpCycleId = null">
                    {{ bpdReview.detail.cancel }}
                </Button>
                <Button type="submit" form="follow-up-form" variant="secondary" :loading="followUpForm.processing">
                    {{ bpdReview.detail.followUpSubmit }}
                </Button>
            </template>
        </Dialog>

        <!-- Dialog riwayat perubahan (CCO) -->
        <Dialog :open="showCcoDialog" :title="bpdReview.detail.ccoDialogTitle" @close="showCcoDialog = false">
            <p v-if="!selectedProject?.changes?.length" class="text-sm text-content-secondary">
                {{ bpdReview.detail.ccoEmpty }}
            </p>
            <SummaryList
                v-else
                :items="
                    selectedProject.changes.map((c) => ({
                        term: `${c.item_label} (${c.field})`,
                        detail: `${c.old_value} → ${c.new_value}${c.reason ? ` · ${c.reason}` : ''}`,
                    }))
                "
            />
            <template #actions>
                <Button type="button" variant="secondary" @click="showCcoDialog = false">
                    {{ bpdReview.detail.close }}
                </Button>
            </template>
        </Dialog>
    </AppLayout>
</template>
