<script setup lang="ts">
// Halaman "Laporan warga" (/bpd/reports). docs/DESIGN.md §§2, 8.2, 8.9, 8.16, 8.18, 9.5, 13.
// - Privasi terjaga: tidak ada email, @username, "Pelapor O", atau lencana sudut avatar.
// - Panel detail terasa seperti percakapan: gelembung warga kiri (surface-subtle), balasan BPD kanan (info-subtle),
//   perbandingan ukuran 3 kartu sejajar (1 kolom di HP), foto aspect-[4/3] + lightbox.
// - Di HP (360 px): dua layar (daftar dulu, detail saat dipilih + tombol "Kembali ke daftar").
// - Di desktop (1440 px): 8 kolom detail kiri + 4 kolom daftar kanan.

import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import StatCard from '@/components/ui/dashboard/StatCard.vue';
import Dialog from '@/components/ui/Dialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime, formatNumber, formatRelativeTime } from '@/lib/format';
import { appNav, bpdReports, checkSpec, reportType } from '@/lib/labels';

interface ProjectOption {
    id: number;
    name: string;
    slug: string;
    public_status: 'none' | 'in_review' | 'reviewed';
    reports_count: number;
    unread_count: number;
    pending_count: number;
}

interface ReportAnswerItem {
    id: number;
    measurement_name: string;
    rab_value: string | null;
    rab_unit: string | null;
    answer: 'match' | 'mismatch' | 'unmeasurable';
    measured_value: string | null;
    measured_unit: string | null;
}

interface ReportPhotoItem {
    id: number;
    position: number;
    url: string;
}

interface InboxReportItem {
    id: number;
    project_id: number;
    project_name: string;
    project_slug: string;
    project_public_status: 'none' | 'in_review' | 'reviewed';
    project_public_url: string;
    project_document_url: string;
    reporter_label: string;
    reporter_name: string;
    reporter_username: string;
    reporter_email: string;
    reporter_initials: string;
    is_google_account: boolean;
    kind: 'mismatch' | 'match' | 'unmeasurable' | 'not_found';
    is_clustered?: boolean;
    cluster_group_id?: string | null;
    distance_m: number | null;
    note: string | null;
    superseded: boolean;
    invalid_reason: string | null;
    bpd_verdict: 'valid' | 'invalid' | null;
    is_verified: boolean;
    bpd_verified_at: string | null;
    bpd_reply: string | null;
    bpd_replied_at: string | null;
    is_new: boolean;
    created_at: string | null;
    answers: ReportAnswerItem[];
    photos: ReportPhotoItem[];
}

type StatusFilterKey = 'all' | 'new' | 'pending' | 'valid' | 'invalid';

const props = defineProps<{
    village: { name: string; slug: string; regency?: string };
    projects: ProjectOption[];
    reports: InboxReportItem[];
    selectedReportId: number | null;
}>();

const activeReportId = ref<number | null>(props.selectedReportId ?? props.reports[0]?.id ?? null);
const mobileView = ref<'list' | 'detail'>(props.selectedReportId ? 'detail' : 'list');
const searchQuery = ref('');
const selectedPeriod = ref('all');
const selectedProjectFilter = ref<number>(0);
const statusFilter = ref<StatusFilterKey>('all');

const confirmingValid = ref(false);
const showInvalidateDialog = ref(false);
const invalidForm = useForm({ reason: '' });

const replyForm = useForm({
    reply: '',
});

const feedbackMessage = ref<string | null>(null);
let feedbackTimer: ReturnType<typeof setTimeout> | null = null;

function showFeedback(message: string): void {
    feedbackMessage.value = message;
    if (feedbackTimer) {
        clearTimeout(feedbackTimer);
    }
    feedbackTimer = setTimeout(() => {
        feedbackMessage.value = null;
        feedbackTimer = null;
    }, 6000);
}

function dismissFeedback(): void {
    feedbackMessage.value = null;
    if (feedbackTimer) {
        clearTimeout(feedbackTimer);
        feedbackTimer = null;
    }
}

// Photo loading skeleton & lightbox state (§8.16)
const loadedPhotoIds = ref<Set<number>>(new Set());
const lightboxIndex = ref<number | null>(null);
const lastLightboxTrigger = ref<HTMLElement | null>(null);

function markPhotoLoaded(photoId: number): void {
    const next = new Set(loadedPhotoIds.value);
    next.add(photoId);
    loadedPhotoIds.value = next;
}

const statusFilterTabs: { key: StatusFilterKey; label: string }[] = [
    { key: 'all', label: bpdReports.filters.all },
    { key: 'new', label: bpdReports.filters.new },
    { key: 'pending', label: bpdReports.filters.pending },
    { key: 'valid', label: bpdReports.filters.valid },
    { key: 'invalid', label: bpdReports.filters.invalid },
];

function isInvalidVerdict(report: InboxReportItem): boolean {
    return report.bpd_verdict === 'invalid' || report.invalid_reason !== null;
}

const unreadCount = computed(() => props.reports.filter((r) => r.is_new && !r.superseded).length);
const pendingCount = computed(() => props.reports.filter((r) => !r.is_verified && !r.superseded).length);
const validCount = computed(() => props.reports.filter((r) => r.is_verified && !isInvalidVerdict(r)).length);
const invalidCount = computed(() => props.reports.filter((r) => r.is_verified && isInvalidVerdict(r)).length);
const verifiedCount = computed(() => validCount.value + invalidCount.value);

const filteredReports = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.reports.filter((r) => {
        if (selectedProjectFilter.value > 0 && r.project_id !== selectedProjectFilter.value) {
            return false;
        }
        if (statusFilter.value === 'new' && !r.is_new) {
            return false;
        }
        if (statusFilter.value === 'valid' && r.bpd_verdict !== 'valid') {
            return false;
        }
        if (statusFilter.value === 'invalid' && !isInvalidVerdict(r)) {
            return false;
        }
        if (statusFilter.value === 'pending' && (r.is_verified || r.superseded)) {
            return false;
        }
        if (q !== '') {
            const haystack = [r.reporter_name, r.project_name, r.note ?? ''].join(' ').toLowerCase();
            return haystack.includes(q);
        }
        return true;
    });
});

const selectedReport = computed<InboxReportItem | null>(() => {
    if (props.reports.length === 0) {
        return null;
    }
    const found = props.reports.find((r) => r.id === activeReportId.value);
    return found ?? filteredReports.value[0] ?? props.reports[0] ?? null;
});

watch(
    () => selectedReport.value?.id,
    () => {
        confirmingValid.value = false;
        lightboxIndex.value = null;
        invalidForm.reset();
        replyForm.reset();
        replyForm.clearErrors();
    },
    { immediate: true },
);

const hasSentReply = computed(() => {
    const reply = selectedReport.value?.bpd_reply;
    return typeof reply === 'string' && reply.trim() !== '';
});

const isReplyDisabled = computed(() => replyForm.reply.trim().length < 3 || replyForm.processing);

const activeLightboxPhoto = computed(() => {
    if (lightboxIndex.value === null || !selectedReport.value) {
        return null;
    }
    const photo = selectedReport.value.photos[lightboxIndex.value];
    if (!photo) {
        return null;
    }
    return {
        url: photo.url,
        label: `${selectedReport.value.reporter_name} · ${bpdReports.detail.photoLabel(photo.position)}`,
        distance_m: selectedReport.value.distance_m,
        created_at: selectedReport.value.created_at,
        index: lightboxIndex.value,
        total: selectedReport.value.photos.length,
    };
});

function selectReport(report: InboxReportItem): void {
    activeReportId.value = report.id;
    mobileView.value = 'detail';
}

function backToList(): void {
    mobileView.value = 'list';
}

function resetFilters(): void {
    searchQuery.value = '';
    selectedProjectFilter.value = 0;
    statusFilter.value = 'all';
    selectedPeriod.value = 'all';
}

function relativeTimeLabel(iso: string | null): string {
    return iso ? formatRelativeTime(iso) : bpdReports.detail.justNow;
}

function fullDateTimeTooltip(iso: string | null): string | undefined {
    return iso ? formatDateTime(iso) : undefined;
}

function verificationBadge(report: InboxReportItem): {
    label: string;
    color: 'positive' | 'negative' | 'warning' | 'info';
} {
    if (report.is_verified) {
        return isInvalidVerdict(report)
            ? { label: bpdReports.status.invalid, color: 'negative' }
            : { label: bpdReports.status.valid, color: 'positive' };
    }
    if (report.is_new) {
        return { label: bpdReports.status.new, color: 'info' };
    }
    return { label: bpdReports.status.pending, color: 'warning' };
}

function answerBadge(answer: ReportAnswerItem['answer']): {
    label: string;
    color: 'positive' | 'negative' | 'neutral';
} {
    if (answer === 'match') {
        return { label: checkSpec.answers.match, color: 'positive' };
    }
    if (answer === 'mismatch') {
        return { label: checkSpec.answers.mismatch, color: 'negative' };
    }
    return { label: checkSpec.answers.unmeasurable, color: 'neutral' };
}

function reportKindBadgeColor(kind: InboxReportItem['kind']): 'negative' | 'positive' | 'neutral' {
    if (kind === 'mismatch' || kind === 'not_found') {
        return 'negative';
    }
    if (kind === 'match') {
        return 'positive';
    }
    return 'neutral';
}

function startValid(): void {
    confirmingValid.value = true;
}

function openInvalidateDialog(): void {
    confirmingValid.value = false;
    invalidForm.reset();
    invalidForm.clearErrors();
    showInvalidateDialog.value = true;
}

function closeInvalidateDialog(): void {
    showInvalidateDialog.value = false;
}

function submitValid(reportId: number): void {
    confirmingValid.value = false;
    const trimmedNote = !hasSentReply.value && replyForm.reply.trim().length >= 3 ? replyForm.reply.trim() : null;
    router.post(`/bpd/reports/${reportId}/validate`, trimmedNote ? { note: trimmedNote } : {}, {
        preserveScroll: true,
        onSuccess: () => {
            if (trimmedNote) {
                replyForm.reset();
            }
            showFeedback(bpdReports.detail.feedback.validated);
        },
    });
}

function submitInvalid(reportId: number): void {
    const trimmedNote = !hasSentReply.value && replyForm.reply.trim().length >= 3 ? replyForm.reply.trim() : null;
    invalidForm
        .transform((data) => (trimmedNote ? { ...data, note: trimmedNote } : data))
        .post(`/bpd/reports/${reportId}/invalidate`, {
            preserveScroll: true,
            onSuccess: () => {
                invalidForm.reset();
                if (trimmedNote) {
                    replyForm.reset();
                }
                closeInvalidateDialog();
                showFeedback(bpdReports.detail.feedback.invalidated);
            },
        });
}

function applyTemplate(text: string): void {
    if (hasSentReply.value) {
        return;
    }
    replyForm.reply = text;
}

function submitReply(): void {
    if (!selectedReport.value || hasSentReply.value || isReplyDisabled.value) {
        return;
    }
    replyForm.post(`/bpd/reports/${selectedReport.value.id}/reply`, {
        preserveScroll: true,
        onSuccess: () => {
            replyForm.reset();
            showFeedback(bpdReports.detail.feedback.replied);
        },
    });
}

function openPhotoLightbox(index: number, event: Event): void {
    lastLightboxTrigger.value = event.currentTarget as HTMLElement | null;
    lightboxIndex.value = index;
}

function closePhotoLightbox(): void {
    lightboxIndex.value = null;
    lastLightboxTrigger.value?.focus();
    lastLightboxTrigger.value = null;
}

function stepLightbox(delta: number): void {
    if (lightboxIndex.value === null || !selectedReport.value) {
        return;
    }
    const total = selectedReport.value.photos.length;
    if (total <= 1) {
        return;
    }
    lightboxIndex.value = (lightboxIndex.value + delta + total) % total;
}

function onLightboxKeydown(event: KeyboardEvent): void {
    if (lightboxIndex.value === null) {
        return;
    }
    if (event.key === 'ArrowRight') {
        event.preventDefault();
        stepLightbox(1);
    } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        stepLightbox(-1);
    }
}

onMounted(() => {
    document.addEventListener('keydown', onLightboxKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onLightboxKeydown);
    if (feedbackTimer) {
        clearTimeout(feedbackTimer);
    }
});
</script>

<template>
    <AppLayout
        v-model:period="selectedPeriod"
        active-nav="bpd-reports"
        :village-name="village.name"
        :village-slug="village.slug"
        :regency="village.regency ?? ''"
        :unread-notifications="unreadCount"
        :show-search="false"
        @filter="resetFilters"
    >
        <Head :title="`${bpdReports.title} · ${village.name}`" />

        <PageHeader
            :title="bpdReports.title"
            :description="bpdReports.description"
            :breadcrumbs="[{ label: appNav.items.bpdReview, href: '/bpd' }, { label: bpdReports.title }]"
        >
            <template #actions>
                <Link
                    href="/bpd"
                    class="inline-flex h-9 items-center justify-center gap-2 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted motion-reduce:transition-none"
                >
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
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                        />
                    </svg>
                    <span>{{ bpdReports.backToReviewAction }}</span>
                </Link>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-6">
            <!-- Umpan balik aksi BPD -->
            <Alert v-if="feedbackMessage" color="positive" dismissible @dismiss="dismissFeedback">
                {{ feedbackMessage }}
            </Alert>

            <!-- Baris KPI: 4 StatCard seragam (§8.1 & §8.18) -->
            <section
                aria-label="Ringkasan laporan warga"
                class="grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-6"
            >
                <StatCard
                    :label="bpdReports.kpi.totalReports"
                    :value="formatNumber(reports.length)"
                    :comparison="bpdReports.kpi.totalReportsComparison"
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
                    :label="bpdReports.kpi.unread"
                    :value="formatNumber(unreadCount)"
                    :comparison="
                        unreadCount === 0 ? bpdReports.kpi.unreadAllReadComparison : bpdReports.kpi.unreadComparison
                    "
                    :delta="
                        unreadCount > 0 ? { value: bpdReports.kpi.newChip, direction: 'none', tone: 'neutral' } : null
                    "
                >
                    <template #icon>
                        <svg
                            v-if="unreadCount === 0"
                            class="h-6 w-6 text-positive"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.75"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <svg
                            v-else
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
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                            />
                        </svg>
                    </template>

                    <template v-if="unreadCount === 0" #value>
                        <span class="inline-flex items-center gap-1.5 text-base font-semibold text-positive">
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
                            <span>{{ bpdReports.kpi.unreadAllRead }}</span>
                        </span>
                    </template>
                </StatCard>

                <StatCard
                    :label="bpdReports.kpi.pending"
                    :value="formatNumber(pendingCount)"
                    :comparison="bpdReports.kpi.pendingComparison"
                    :delta="
                        pendingCount > 0
                            ? { value: bpdReports.kpi.pendingChip, direction: 'none', tone: 'warning' }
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
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                    </template>
                </StatCard>

                <StatCard
                    :label="bpdReports.kpi.verified"
                    :value="formatNumber(verifiedCount)"
                    :comparison="bpdReports.kpi.verifiedComparison(validCount, invalidCount)"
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
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                    </template>
                </StatCard>
            </section>

            <!-- Empty state bila belum ada laporan warga sama sekali -->
            <Card v-if="reports.length === 0" padding="app">
                <EmptyState
                    :title="bpdReports.empty.title"
                    :description="bpdReports.empty.description"
                    illustration="search-empty"
                />
            </Card>

            <!-- Layout 12 Kolom (Desktop: Detail kiri 8 kol + Daftar kanan 4 kol; HP: dua layar terpisah) -->
            <div v-else class="grid items-start gap-6 lg:grid-cols-12">
                <!-- KOLOM KIRI (8 Kolom): Detail Percakapan Laporan Warga -->
                <section
                    v-if="selectedReport"
                    :class="[
                        'divide-y divide-stroke overflow-hidden rounded-lg border border-stroke bg-surface lg:col-span-8',
                        mobileView === 'detail' ? 'block' : 'hidden lg:block',
                    ]"
                    aria-label="Detail laporan warga dan tanggapan BPD"
                >
                    <!-- Tombol kembali ke daftar (khusus HP < lg) -->
                    <div class="flex items-center border-b border-stroke bg-surface-subtle px-4 py-3 lg:hidden">
                        <button
                            type="button"
                            class="inline-flex h-9 items-center gap-2 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted motion-reduce:transition-none"
                            @click="backToList"
                        >
                            <svg
                                class="h-4 w-4 shrink-0 text-content-secondary"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>{{ bpdReports.backToListAction }}</span>
                        </button>
                    </div>

                    <!-- 1. Header Detail: Avatar + Nama + Satu Baris Proyek/GPS + Status Tunggal + 2 Tombol h-8 -->
                    <header class="space-y-4 p-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-subtle text-sm font-semibold text-primary"
                                    aria-hidden="true"
                                >
                                    {{ selectedReport.reporter_initials }}
                                </span>

                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                        <h2 class="truncate text-base font-semibold text-content">
                                            {{ selectedReport.reporter_name }}
                                        </h2>
                                        <time
                                            :datetime="selectedReport.created_at ?? undefined"
                                            :title="fullDateTimeTooltip(selectedReport.created_at)"
                                            class="text-sm text-content-secondary tabular-nums"
                                        >
                                            {{ relativeTimeLabel(selectedReport.created_at) }}
                                        </time>
                                    </div>

                                    <p class="truncate text-sm text-content-secondary tabular-nums">
                                        {{ selectedReport.project_name }}
                                        <template v-if="selectedReport.distance_m !== null">
                                            ·
                                            {{
                                                bpdReports.detail.gpsDistance(
                                                    formatNumber(Math.round(selectedReport.distance_m)),
                                                )
                                            }}
                                        </template>
                                    </p>
                                </div>
                            </div>

                            <Badge :color="verificationBadge(selectedReport).color">
                                {{ verificationBadge(selectedReport).label }}
                            </Badge>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                :href="selectedReport.project_public_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex h-8 items-center gap-1.5 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted motion-reduce:transition-none"
                            >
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
                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"
                                    />
                                </svg>
                                <span>{{ bpdReports.detail.openPublic }}</span>
                            </a>
                            <a
                                :href="selectedReport.project_document_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex h-8 items-center gap-1.5 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted motion-reduce:transition-none"
                            >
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
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                    />
                                </svg>
                                <span>{{ bpdReports.detail.openRab }}</span>
                            </a>
                        </div>
                    </header>

                    <!-- 2. Percakapan, Perbandingan Ukuran & Foto Bukti -->
                    <div class="space-y-6 p-6">
                        <Alert v-if="selectedReport.is_clustered" color="warning" :title="bpdReports.status.clustered">
                            {{ bpdReports.detail.clusterNotice }}
                        </Alert>

                        <!-- Gelembung pesan warga (kiri, surface-subtle) -->
                        <div class="flex justify-start">
                            <div class="w-full max-w-2xl space-y-2 rounded-lg bg-surface-subtle p-4">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="text-sm font-semibold text-content">
                                        {{ selectedReport.reporter_name }}
                                    </span>
                                    <time
                                        :datetime="selectedReport.created_at ?? undefined"
                                        :title="fullDateTimeTooltip(selectedReport.created_at)"
                                        class="text-sm text-content-secondary tabular-nums"
                                    >
                                        {{ relativeTimeLabel(selectedReport.created_at) }}
                                    </time>
                                </div>
                                <p v-if="selectedReport.note" class="text-base text-content">
                                    {{ selectedReport.note }}
                                </p>
                                <p v-else class="text-sm text-content-secondary">
                                    {{ bpdReports.detail.noNoteFallback }}
                                </p>
                            </div>
                        </div>

                        <!-- Perbandingan ukuran: 3 kartu kecil sejajar (1 kolom di HP) + lencana hasil keseluruhan -->
                        <div v-if="selectedReport.answers.length > 0" class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-content">
                                    {{ bpdReports.detail.measurementsHeading }}
                                </h3>
                                <Badge :color="reportKindBadgeColor(selectedReport.kind)">
                                    {{ reportType[selectedReport.kind] }}
                                </Badge>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div
                                    v-for="ans in selectedReport.answers"
                                    :key="ans.id"
                                    class="flex flex-col justify-between gap-2 rounded-lg border border-stroke bg-surface p-3.5"
                                >
                                    <div class="space-y-1">
                                        <p class="text-sm font-medium text-content">
                                            {{ ans.measurement_name }}
                                        </p>
                                        <p class="text-sm text-content-secondary tabular-nums">
                                            <template v-if="ans.answer === 'mismatch' && ans.measured_value !== null">
                                                {{ bpdReports.detail.measuredPrefix }}
                                                {{ formatNumber(ans.measured_value) }} {{ ans.measured_unit ?? '' }}
                                            </template>
                                            <template v-else-if="ans.rab_value !== null">
                                                {{ bpdReports.detail.rabPrefix }}
                                                {{ formatNumber(ans.rab_value) }} {{ ans.rab_unit ?? '' }}
                                            </template>
                                            <template v-else>—</template>
                                        </p>
                                        <p
                                            v-if="ans.answer === 'mismatch' && ans.rab_value !== null"
                                            class="text-sm text-content-secondary tabular-nums"
                                        >
                                            {{ bpdReports.detail.rabPrefix }}
                                            {{ formatNumber(ans.rab_value) }} {{ ans.rab_unit ?? '' }}
                                        </p>
                                    </div>
                                    <div>
                                        <Badge :color="answerBadge(ans.answer).color">
                                            {{ answerBadge(ans.answer).label }}
                                        </Badge>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Foto bukti lapangan aspect-[4/3] + lightbox (§8.16) -->
                        <div v-if="selectedReport.photos.length > 0" class="space-y-3">
                            <h3 class="text-sm font-semibold text-content">
                                {{ bpdReports.detail.photosHeading(selectedReport.photos.length) }}
                            </h3>
                            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                                <figure
                                    v-for="(photo, index) in selectedReport.photos"
                                    :key="photo.id"
                                    class="space-y-1.5"
                                >
                                    <button
                                        type="button"
                                        class="group relative block aspect-[4/3] w-full overflow-hidden rounded-lg border border-stroke bg-surface-muted text-left transition-colors duration-150 hover:border-primary motion-reduce:transition-none"
                                        :aria-label="`${bpdReports.detail.photoLabel(photo.position)} — ${selectedReport.reporter_name}`"
                                        @click="openPhotoLightbox(index, $event)"
                                    >
                                        <div
                                            v-if="!loadedPhotoIds.has(photo.id)"
                                            class="absolute inset-0 bg-surface-muted"
                                            aria-hidden="true"
                                        />
                                        <img
                                            :src="photo.url"
                                            :alt="`Foto bukti ${photo.position} dari ${selectedReport.reporter_name}`"
                                            loading="lazy"
                                            class="h-full w-full object-cover"
                                            @load="markPhotoLoaded(photo.id)"
                                        />
                                        <span
                                            class="pointer-events-none absolute inset-0 flex items-center justify-center bg-content/0 text-content-inverse transition-colors duration-150 group-hover:bg-content/30 motion-reduce:transition-none"
                                            aria-hidden="true"
                                        >
                                            <svg
                                                class="h-6 w-6 opacity-0 transition-opacity duration-150 group-hover:opacity-100 motion-reduce:transition-none"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="1.75"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M21 21l-4.35-4.35M11 8v6m-3-3h6m4 0a7 7 0 11-14 0 7 7 0 0114 0z"
                                                />
                                            </svg>
                                        </span>
                                    </button>
                                    <figcaption class="text-sm text-content-secondary">
                                        {{ bpdReports.detail.photoLabel(photo.position) }}
                                    </figcaption>
                                </figure>
                            </div>
                        </div>

                        <!-- Gelembung balasan BPD (kanan, info-subtle) -->
                        <div v-if="hasSentReply" class="flex justify-end">
                            <div class="w-full max-w-2xl space-y-2 rounded-lg bg-info-subtle p-4">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="text-sm font-semibold text-info">
                                        {{ bpdReports.detail.bpdSenderLabel(village.name) }}
                                    </span>
                                    <time
                                        v-if="selectedReport.bpd_replied_at"
                                        :datetime="selectedReport.bpd_replied_at"
                                        :title="fullDateTimeTooltip(selectedReport.bpd_replied_at)"
                                        class="text-sm text-content-secondary tabular-nums"
                                    >
                                        {{ relativeTimeLabel(selectedReport.bpd_replied_at) }}
                                    </time>
                                </div>
                                <p class="text-base text-content">
                                    {{ selectedReport.bpd_reply }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Bagian Bawah: Kalimat Manusia saat Selesai, atau Panel Tindakan saat Belum Diverifikasi -->
                    <div
                        v-if="selectedReport.is_verified"
                        class="flex flex-col gap-2 bg-surface-subtle px-6 py-4 text-sm text-content-secondary"
                    >
                        <p class="flex items-start gap-2">
                            <svg
                                v-if="!isInvalidVerdict(selectedReport)"
                                class="mt-0.5 h-4 w-4 shrink-0 text-positive"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <svg
                                v-else
                                class="mt-0.5 h-4 w-4 shrink-0 text-negative"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>
                                {{
                                    isInvalidVerdict(selectedReport)
                                        ? bpdReports.detail.verifiedInvalidSentence(
                                              selectedReport.bpd_verified_at
                                                  ? formatDateTime(selectedReport.bpd_verified_at)
                                                  : null,
                                              selectedReport.invalid_reason,
                                          )
                                        : bpdReports.detail.verifiedValidSentence(
                                              selectedReport.bpd_verified_at
                                                  ? formatDateTime(selectedReport.bpd_verified_at)
                                                  : null,
                                          )
                                }}
                            </span>
                        </p>
                        <p v-if="hasSentReply" class="pl-6 text-sm text-content-secondary">
                            {{ bpdReports.detail.replySentSentence }}
                        </p>
                    </div>

                    <div v-else class="space-y-4 p-6">
                        <div class="space-y-1">
                            <h3 class="text-sm font-semibold text-content">
                                {{ bpdReports.detail.verdictQuestion }}
                            </h3>
                            <p class="text-sm text-content-secondary">
                                {{ bpdReports.detail.verdictHelp }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Button type="button" variant="secondary" @click="startValid">
                                <svg
                                    class="h-4 w-4 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>{{ bpdReports.detail.markValid }}</span>
                            </Button>
                            <Button type="button" variant="ghost-danger" @click="openInvalidateDialog">
                                <svg
                                    class="h-4 w-4 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>{{ bpdReports.detail.markInvalid }}</span>
                            </Button>
                        </div>

                        <!-- Konfirmasi Valid -->
                        <Alert v-if="confirmingValid" color="positive">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span>{{ bpdReports.detail.confirmValidText }}</span>
                                <div class="flex flex-wrap items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        @click="submitValid(selectedReport.id)"
                                    >
                                        {{ bpdReports.detail.confirmValidAction }}
                                    </Button>
                                    <Button type="button" variant="ghost" size="sm" @click="confirmingValid = false">
                                        {{ bpdReports.detail.cancel }}
                                    </Button>
                                </div>
                            </div>
                        </Alert>
                    </div>

                    <!-- 4. Kolom Catatan Balasan BPD (hanya tampil bila belum dibalas) -->
                    <div v-if="!hasSentReply" class="space-y-5 p-6">
                        <div class="space-y-2.5">
                            <p class="text-sm font-medium text-content-secondary">
                                {{ bpdReports.detail.quickTemplatesHeading }}
                            </p>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <button
                                    v-for="(tpl, idx) in bpdReports.detail.quickReplyTemplates"
                                    :key="idx"
                                    type="button"
                                    class="flex min-h-11 flex-col items-start gap-0.5 rounded-md border border-stroke bg-surface p-3 text-left transition-colors duration-150 hover:border-primary hover:bg-primary-subtle/40 motion-reduce:transition-none"
                                    @click="applyTemplate(tpl.text)"
                                >
                                    <span class="text-sm font-medium text-content">{{ tpl.title }}</span>
                                    <span class="text-sm text-content-secondary">{{ tpl.subtitle }}</span>
                                </button>
                            </div>
                        </div>

                        <form class="space-y-3" @submit.prevent="submitReply">
                            <label for="bpd-reply-input" class="block text-sm font-medium text-content">
                                {{ bpdReports.detail.replyLabel }}
                            </label>

                            <input
                                id="bpd-reply-input"
                                v-model="replyForm.reply"
                                type="text"
                                :placeholder="bpdReports.detail.replyPlaceholder"
                                :aria-describedby="replyForm.errors.reply ? 'bpd-reply-error' : 'bpd-reply-hint'"
                                :class="[
                                    'h-11 w-full rounded-md border bg-surface px-3.5 text-base text-content placeholder:text-content-tertiary',
                                    replyForm.errors.reply ? 'border-negative-solid' : 'border-stroke-strong',
                                ]"
                            />

                            <p v-if="replyForm.errors.reply" id="bpd-reply-error" class="text-sm text-negative">
                                {{ replyForm.errors.reply }}
                            </p>

                            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
                                <p id="bpd-reply-hint" class="text-sm text-content-secondary">
                                    {{ isReplyDisabled ? bpdReports.detail.replyDisabledReason : '' }}
                                </p>
                                <div class="flex shrink-0 justify-end">
                                    <Button
                                        type="submit"
                                        variant="primary"
                                        :disabled="isReplyDisabled"
                                        :loading="replyForm.processing"
                                    >
                                        <svg
                                            class="h-4 w-4 shrink-0"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            stroke-width="1.75"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"
                                            />
                                        </svg>
                                        <span>{{ bpdReports.detail.replySubmit }}</span>
                                    </Button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div
                        v-else-if="!selectedReport.is_verified"
                        class="bg-surface-subtle px-6 py-4 text-sm text-content-secondary"
                    >
                        {{ bpdReports.detail.replySentSentence }}
                    </div>
                </section>

                <!-- KOLOM KANAN (4 Kolom): Daftar Laporan Warga -->
                <aside
                    :class="[
                        'flex flex-col overflow-hidden rounded-lg border border-stroke bg-surface lg:col-span-4',
                        mobileView === 'list' ? 'flex' : 'hidden lg:flex',
                    ]"
                    aria-label="Daftar laporan warga"
                >
                    <div class="space-y-3.5 border-b border-stroke p-6">
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-semibold text-content">{{ bpdReports.listTitle }}</h2>
                            <span
                                class="rounded-full bg-surface-muted px-2 py-0.5 text-xs font-medium text-content-secondary tabular-nums"
                            >
                                {{ formatNumber(filteredReports.length) }}
                            </span>
                        </div>

                        <!-- Pencarian daftar laporan -->
                        <div class="relative">
                            <label for="inbox-report-search" class="sr-only">
                                {{ bpdReports.searchLabel }}
                            </label>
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
                                id="inbox-report-search"
                                v-model="searchQuery"
                                type="search"
                                :placeholder="bpdReports.searchPlaceholder"
                                class="h-10 w-full rounded-md border border-stroke-strong bg-surface pr-3 pl-9 text-sm text-content placeholder:text-content-tertiary"
                            />
                        </div>

                        <!-- Filter proyek -->
                        <div v-if="projects.length > 1">
                            <label for="inbox-project-select" class="sr-only">
                                {{ bpdReports.projectSelectLabel }}
                            </label>
                            <select
                                id="inbox-project-select"
                                v-model="selectedProjectFilter"
                                class="h-10 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content"
                            >
                                <option :value="0">{{ bpdReports.allProjectsOption(reports.length) }}</option>
                                <option v-for="proj in projects" :key="proj.id" :value="proj.id">
                                    {{ proj.name }} ({{ formatNumber(proj.reports_count) }})
                                </option>
                            </select>
                        </div>

                        <!-- Segmen status satu baris -->
                        <div class="no-scrollbar overflow-x-auto">
                            <div
                                class="inline-flex rounded-md border border-stroke bg-surface-subtle p-0.5"
                                role="group"
                                aria-label="Filter status laporan"
                            >
                                <button
                                    v-for="tab in statusFilterTabs"
                                    :key="tab.key"
                                    type="button"
                                    :aria-pressed="statusFilter === tab.key"
                                    :class="[
                                        'h-8 rounded-md px-2.5 text-sm font-medium whitespace-nowrap transition-colors duration-150 motion-reduce:transition-none',
                                        statusFilter === tab.key
                                            ? 'bg-surface text-primary'
                                            : 'text-content-secondary hover:text-content',
                                    ]"
                                    @click="statusFilter = tab.key"
                                >
                                    {{ tab.label }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div v-if="filteredReports.length === 0" class="p-6">
                        <EmptyState
                            :title="bpdReports.emptyFiltered.title"
                            :description="bpdReports.emptyFiltered.description"
                            illustration="search-empty"
                        >
                            <Button type="button" variant="secondary" size="sm" @click="resetFilters">
                                {{ bpdReports.emptyFiltered.action }}
                            </Button>
                        </EmptyState>
                    </div>

                    <!-- Daftar item maksimal 3 baris + titik biru belum dibuka + thin-scrollbar -->
                    <div v-else class="thin-scrollbar max-h-[680px] divide-y divide-stroke overflow-y-auto">
                        <button
                            v-for="item in filteredReports"
                            :key="item.id"
                            type="button"
                            :aria-current="selectedReport?.id === item.id ? 'true' : undefined"
                            :class="[
                                'flex w-full items-start gap-3 border-l-2 p-4 text-left transition-colors duration-150 motion-reduce:transition-none',
                                selectedReport?.id === item.id
                                    ? 'border-l-primary bg-primary-subtle'
                                    : 'border-l-transparent hover:bg-surface-muted/60',
                            ]"
                            @click="selectReport(item)"
                        >
                            <span
                                :class="[
                                    'mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                    selectedReport?.id === item.id
                                        ? 'bg-primary text-content-inverse'
                                        : 'bg-surface-muted text-content',
                                ]"
                                aria-hidden="true"
                            >
                                {{ item.reporter_initials }}
                            </span>

                            <div class="min-w-0 flex-1 space-y-1">
                                <!-- Baris 1: Nama + titik biru belum dibuka + waktu relatif -->
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex min-w-0 items-center gap-1.5">
                                        <span
                                            v-if="item.is_new"
                                            class="h-2 w-2 shrink-0 rounded-full bg-primary"
                                            :aria-label="bpdReports.status.new"
                                        />
                                        <span
                                            :class="[
                                                'truncate text-sm font-semibold',
                                                selectedReport?.id === item.id ? 'text-primary' : 'text-content',
                                            ]"
                                        >
                                            {{ item.reporter_name }}
                                        </span>
                                    </span>
                                    <time
                                        :datetime="item.created_at ?? undefined"
                                        :title="fullDateTimeTooltip(item.created_at)"
                                        class="shrink-0 text-sm text-content-secondary tabular-nums"
                                    >
                                        {{ relativeTimeLabel(item.created_at) }}
                                    </time>
                                </div>

                                <!-- Baris 2: Proyek -->
                                <p class="truncate text-sm text-content-secondary">
                                    {{ item.project_name }}
                                </p>

                                <!-- Baris 3: Cuplikan + Badge status -->
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm text-content-secondary">
                                        {{ item.note || `${reportType[item.kind]} (${item.answers.length} ukuran)` }}
                                    </p>

                                    <Badge v-if="item.is_verified && isInvalidVerdict(item)" color="negative">
                                        {{ bpdReports.status.invalid }}
                                    </Badge>
                                    <Badge v-else-if="item.is_verified" color="positive">
                                        {{ bpdReports.status.valid }}
                                    </Badge>
                                    <Badge v-else-if="item.is_new" color="info">
                                        {{ bpdReports.status.new }}
                                    </Badge>
                                    <Badge v-else-if="!item.superseded" color="warning">
                                        {{ bpdReports.status.pendingShort }}
                                    </Badge>
                                </div>
                            </div>
                        </button>
                    </div>
                </aside>
            </div>
        </div>

        <!-- Dialog Konfirmasi Tandai Tidak Valid (§8.9) -->
        <Dialog
            :open="showInvalidateDialog && selectedReport !== null"
            :title="bpdReports.detail.invalidateDialogTitle"
            @close="closeInvalidateDialog"
        >
            <form
                v-if="selectedReport"
                id="invalidate-report-form"
                class="space-y-4"
                @submit.prevent="submitInvalid(selectedReport.id)"
            >
                <p class="text-sm text-content-secondary">
                    {{ bpdReports.detail.invalidateDialogBody(selectedReport.reporter_name) }}
                </p>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="preset in bpdReports.detail.invalidReasonPresets"
                        :key="preset"
                        type="button"
                        :class="[
                            'h-8 rounded-md border px-3 text-sm font-medium whitespace-nowrap transition-colors duration-150 motion-reduce:transition-none',
                            invalidForm.reason === preset
                                ? 'border-primary bg-primary-subtle text-primary'
                                : 'border-stroke bg-surface text-content-secondary hover:bg-surface-muted hover:text-content',
                        ]"
                        @click="invalidForm.reason = preset"
                    >
                        {{ preset }}
                    </button>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="inbox-invalid-reason" class="text-sm font-medium text-content">
                        {{ bpdReports.detail.invalidateReasonLabel }}
                    </label>
                    <input
                        id="inbox-invalid-reason"
                        v-model="invalidForm.reason"
                        type="text"
                        :placeholder="bpdReports.detail.invalidateReasonPlaceholder"
                        :aria-describedby="invalidForm.errors.reason ? 'inbox-invalid-error' : undefined"
                        :class="[
                            'h-11 w-full rounded-md border bg-surface px-3 text-base text-content placeholder:text-content-tertiary',
                            invalidForm.errors.reason ? 'border-negative-solid' : 'border-stroke-strong',
                        ]"
                    />
                    <p v-if="invalidForm.errors.reason" id="inbox-invalid-error" class="text-sm text-negative">
                        {{ invalidForm.errors.reason }}
                    </p>
                </div>
            </form>

            <template #actions>
                <Button type="button" variant="secondary" @click="closeInvalidateDialog">
                    {{ bpdReports.detail.cancel }}
                </Button>
                <Button type="submit" form="invalidate-report-form" variant="danger" :loading="invalidForm.processing">
                    {{ bpdReports.detail.invalidateConfirm }}
                </Button>
            </template>
        </Dialog>

        <!-- Dialog Lightbox Foto Bukti Laporan Warga (§8.16) -->
        <Dialog
            :open="activeLightboxPhoto !== null"
            :title="activeLightboxPhoto?.label ?? ''"
            @close="closePhotoLightbox"
        >
            <div v-if="activeLightboxPhoto" class="space-y-3">
                <div
                    class="flex flex-wrap items-center justify-between gap-2 text-sm text-content-secondary tabular-nums"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge v-if="activeLightboxPhoto.distance_m !== null" color="info">
                            {{
                                bpdReports.detail.gpsDistance(formatNumber(Math.round(activeLightboxPhoto.distance_m)))
                            }}
                        </Badge>
                        <span v-if="activeLightboxPhoto.created_at">
                            {{ bpdReports.detail.uploadedAtPrefix }}
                            {{ formatDateTime(activeLightboxPhoto.created_at) }}
                        </span>
                    </div>
                    <span v-if="activeLightboxPhoto.total > 1">
                        {{ activeLightboxPhoto.index + 1 }} / {{ activeLightboxPhoto.total }}
                    </span>
                </div>

                <div class="relative flex items-center justify-center overflow-hidden rounded-lg bg-black p-2">
                    <img
                        :src="activeLightboxPhoto.url"
                        :alt="activeLightboxPhoto.label"
                        class="max-h-[65vh] w-auto max-w-full rounded-md object-contain"
                    />
                </div>
            </div>

            <template #actions>
                <Button
                    v-if="activeLightboxPhoto && activeLightboxPhoto.total > 1"
                    type="button"
                    variant="secondary"
                    @click="stepLightbox(-1)"
                >
                    {{ bpdReports.detail.prevPhoto }}
                </Button>
                <Button
                    v-if="activeLightboxPhoto && activeLightboxPhoto.total > 1"
                    type="button"
                    variant="secondary"
                    @click="stepLightbox(1)"
                >
                    {{ bpdReports.detail.nextPhoto }}
                </Button>
                <Button type="button" variant="secondary" @click="closePhotoLightbox">
                    {{ bpdReports.detail.closePreview }}
                </Button>
            </template>
        </Dialog>
    </AppLayout>
</template>
