<script setup lang="ts">
// Halaman "Laporan warga" (/bpd/reports). docs/DESIGN.md §§6, 7, 8, 9, 10, 15.
// - Menggunakan AppLayout standar BPD (active-nav="bpd-reports") agar sidebar konsisten dengan Tinjauan BPD.
// - PageHeader: H1 "Laporan warga" + kalimat fungsi (§9.2).
// - KPI 4 StatCard seragam (§8.1).
// - Filter per proyek, daftar pelapor Google, detail laporan + foto geotag, verifikasi final, dan 1x balasan BPD.
// - Satu tombol primary di seluruh layar ("Kirim balasan").

import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/dashboard/CardHeader.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import StatCard from '@/components/ui/dashboard/StatCard.vue';
import Dialog from '@/components/ui/Dialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatDateTime, formatNumber } from '@/lib/format';
import { bpdReports, checkSpec, reportType } from '@/lib/labels';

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
const searchQuery = ref('');
const selectedPeriod = ref('all');
const selectedProjectFilter = ref<number>(0);
const statusFilter = ref<StatusFilterKey>('all');

const confirmingValid = ref(false);
const showInvalidateDialog = ref(false);
const invalidReasonPresets = ['Foto tidak relevan', 'Bukan proyek ini', 'Duplikat'] as const;
const invalidForm = useForm({ reason: '' });

const replyForm = useForm({
    reply: '',
});

const activeLightboxPhoto = ref<{
    url: string;
    label: string;
    distance_m: number | null;
    created_at: string | null;
} | null>(null);

const quickReplyTemplates = [
    {
        title: 'Terima & cek lokasi',
        subtitle: 'Jadwalkan tinjauan fisik bersama Pemdes',
        text: 'Terima kasih atas laporan Cek Spek Anda. BPD telah menerima bukti foto dan menjadwalkan pengecekan fisik di lokasi proyek bersama Pemerintah Desa.',
    },
    {
        title: 'Masuk sidang pleno BPD',
        subtitle: 'Catat sebagai bahan musyawarah siklus aktif',
        text: 'Laporan dan hasil ukur lapangan ini dinyatakan valid serta dimasukkan sebagai bahan tinjauan resmi BPD pada siklus berjalan.',
    },
    {
        title: 'Sesuai spesifikasi RAB',
        subtitle: 'Konfirmasi ukuran sudah sesuai dokumen',
        text: 'Terima kasih atas partisipasinya menjaga transparansi desa. Hasil pengukuran lapangan telah sesuai dengan spesifikasi teknis pada RAB proyek.',
    },
    {
        title: 'Minta foto lebih jelas',
        subtitle: 'Titik ukur belum terlihat jelas di foto',
        text: 'Foto dokumentasi belum memperlihatkan titik pengukuran secara jelas. Silakan kirim pembaruan laporan dari lokasi proyek bila diperlukan.',
    },
] as const;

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
            const haystack = [
                r.reporter_name,
                r.reporter_username,
                r.reporter_email,
                r.reporter_label,
                r.project_name,
                r.note ?? '',
            ]
                .join(' ')
                .toLowerCase();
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

function selectReport(report: InboxReportItem): void {
    activeReportId.value = report.id;
}

function selectProject(projectId: number): void {
    if (selectedProjectFilter.value === projectId) {
        selectedProjectFilter.value = 0;
        return;
    }
    selectedProjectFilter.value = projectId;
    const first = props.reports.find((r) => r.project_id === projectId);
    if (first) {
        activeReportId.value = first.id;
    }
}

function resetFilters(): void {
    searchQuery.value = '';
    selectedProjectFilter.value = 0;
    statusFilter.value = 'all';
    selectedPeriod.value = 'all';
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
    if (!selectedReport.value || hasSentReply.value) {
        return;
    }
    replyForm.post(`/bpd/reports/${selectedReport.value.id}/reply`, {
        preserveScroll: true,
        onSuccess: () => {
            replyForm.reset();
        },
    });
}

function openPhotoLightbox(report: InboxReportItem, photo: ReportPhotoItem): void {
    activeLightboxPhoto.value = {
        url: photo.url,
        label: `${report.reporter_name} (${report.reporter_label}) — Foto ${photo.position}`,
        distance_m: report.distance_m,
        created_at: report.created_at,
    };
}

function closePhotoLightbox(): void {
    activeLightboxPhoto.value = null;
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
</script>

<template>
    <AppLayout
        v-model:search="searchQuery"
        v-model:period="selectedPeriod"
        active-nav="bpd-reports"
        :village-name="village.name"
        :village-slug="village.slug"
        :regency="village.regency ?? ''"
        :unread-notifications="unreadCount"
        @filter="resetFilters"
    >
        <Head :title="`${bpdReports.title} · ${village.name}`" />

        <PageHeader :title="bpdReports.title" :description="bpdReports.description">
            <template #actions>
                <Button href="/bpd" variant="secondary">
                    {{ bpdReports.backToReviewAction }}
                </Button>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-6">
            <!-- Baris KPI: 4 StatCard seragam (§7.4 & §8.1) -->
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
                    :comparison="bpdReports.kpi.unreadComparison"
                    :delta="
                        unreadCount > 0 ? { value: bpdReports.kpi.newChip, direction: 'up', tone: 'neutral' } : null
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
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                            />
                        </svg>
                    </template>
                </StatCard>

                <StatCard
                    :label="bpdReports.kpi.pending"
                    :value="formatNumber(pendingCount)"
                    :comparison="bpdReports.kpi.pendingComparison"
                    :delta="
                        pendingCount > 0
                            ? { value: bpdReports.kpi.pendingChip, direction: 'up', tone: 'negative' }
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

            <!-- Filter per proyek fisik desa -->
            <Card v-if="projects.length > 0" padding="app" class="flex flex-col gap-4">
                <CardHeader :title="bpdReports.projectsTitle" :subtitle="bpdReports.projectsSubtitle">
                    <template #controls>
                        <Badge color="neutral">{{ bpdReports.projectsCount(projects.length) }}</Badge>
                    </template>
                </CardHeader>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <button
                        v-for="proj in projects"
                        :key="proj.id"
                        type="button"
                        :aria-pressed="selectedProjectFilter === proj.id"
                        :class="[
                            'flex flex-col gap-3 rounded-lg border p-4 text-left transition-colors',
                            selectedProjectFilter === proj.id
                                ? 'border-primary bg-primary-subtle/60'
                                : 'border-stroke bg-surface hover:bg-surface-muted/60',
                        ]"
                        @click="selectProject(proj.id)"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <span
                                :class="[
                                    'text-sm font-semibold',
                                    selectedProjectFilter === proj.id ? 'text-primary' : 'text-content',
                                ]"
                            >
                                {{ proj.name }}
                            </span>
                            <Badge v-if="proj.public_status === 'in_review'" color="warning">Dalam tinjauan</Badge>
                            <Badge v-else-if="proj.public_status === 'reviewed'" color="info">Ditinjau BPD</Badge>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Badge color="neutral">{{ proj.reports_count }} laporan</Badge>
                            <Badge v-if="proj.unread_count > 0" color="info">{{ proj.unread_count }} baru</Badge>
                            <Badge v-if="proj.pending_count > 0" color="warning">
                                {{ proj.pending_count }} menunggu
                            </Badge>
                        </div>
                    </button>
                </div>
            </Card>

            <!-- Empty state bila belum ada laporan warga sama sekali -->
            <Card v-if="reports.length === 0" padding="app">
                <EmptyState
                    :title="bpdReports.empty.title"
                    :description="bpdReports.empty.description"
                    illustration="search-empty"
                >
                    <Button variant="secondary" href="/bpd">
                        {{ bpdReports.empty.action }}
                    </Button>
                </EmptyState>
            </Card>

            <!-- Layout 2 Kolom: Kiri (8 kol) Detail Laporan + Validasi & Balasan | Kanan (4 kol) Daftar Pelapor -->
            <div v-else class="grid items-start gap-6 lg:grid-cols-12">
                <!-- KOLOM KIRI (8 Kolom): Detail Laporan Warga -->
                <section
                    v-if="selectedReport"
                    class="flex flex-col overflow-hidden rounded-lg border border-stroke bg-surface lg:col-span-8"
                    aria-label="Detail laporan dan balasan BPD"
                >
                    <!-- 1. Header Profil Pelapor -->
                    <header
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-stroke bg-surface px-6 py-4"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="relative shrink-0">
                                <div
                                    class="flex h-11 w-11 items-center justify-center rounded-full border border-stroke bg-primary-subtle text-sm font-bold text-primary"
                                >
                                    {{ selectedReport.reporter_initials }}
                                </div>
                                <span
                                    class="absolute -right-0.5 -bottom-0.5 flex h-4 w-4 items-center justify-center rounded-full border border-stroke bg-surface text-xs font-bold text-primary"
                                    title="Terverifikasi Masuk dengan Google"
                                >
                                    G
                                </span>
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="truncate text-base font-semibold text-content">
                                        {{ selectedReport.reporter_name }}
                                    </h2>
                                    <span class="text-sm font-medium text-content-tertiary">
                                        {{ selectedReport.reporter_username }}
                                    </span>
                                    <Badge color="neutral">{{ selectedReport.reporter_label }}</Badge>
                                </div>
                                <p class="mt-0.5 truncate text-sm text-content-secondary tabular-nums">
                                    {{ selectedReport.reporter_email }} ·
                                    {{
                                        selectedReport.created_at
                                            ? formatDateTime(selectedReport.created_at)
                                            : 'Baru saja'
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Badge :color="reportKindBadgeColor(selectedReport.kind)">
                                {{ reportType[selectedReport.kind] }}
                            </Badge>
                            <Badge v-if="selectedReport.is_clustered" color="warning">
                                {{ bpdReports.status.clustered }}
                            </Badge>
                            <Badge
                                v-if="selectedReport.is_verified"
                                :color="isInvalidVerdict(selectedReport) ? 'negative' : 'positive'"
                            >
                                {{
                                    isInvalidVerdict(selectedReport)
                                        ? bpdReports.status.invalid
                                        : bpdReports.status.valid
                                }}
                            </Badge>
                            <Badge v-else-if="selectedReport.is_new" color="info">{{ bpdReports.status.new }}</Badge>
                            <Badge v-else color="warning">{{ bpdReports.status.pending }}</Badge>
                        </div>
                    </header>

                    <!-- Sub-Header Konteks Proyek -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-stroke bg-surface-subtle px-6 py-3 text-sm"
                    >
                        <div class="flex flex-wrap items-center gap-2 text-content-secondary">
                            <span class="font-semibold text-content">
                                {{ bpdReports.detail.projectPrefix }} {{ selectedReport.project_name }}
                            </span>
                            <Badge
                                v-if="selectedReport.distance_m !== null"
                                :color="selectedReport.distance_m <= 300 ? 'positive' : 'warning'"
                            >
                                GPS {{ Math.round(selectedReport.distance_m) }} m
                            </Badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                :href="selectedReport.project_public_url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex h-8 items-center rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors hover:bg-surface-muted"
                            >
                                {{ bpdReports.detail.openPublic }}
                            </a>
                            <a
                                :href="selectedReport.project_document_url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex h-8 items-center rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors hover:bg-surface-muted"
                            >
                                {{ bpdReports.detail.openRab }}
                            </a>
                        </div>
                    </div>

                    <!-- 2. Isi Laporan Warga & Bukti Foto Ber-geotag -->
                    <div class="flex flex-col gap-5 p-6">
                        <Alert v-if="selectedReport.is_clustered" color="warning" :title="bpdReports.status.clustered">
                            {{ bpdReports.detail.clusterNotice }}
                        </Alert>
                        <div class="flex flex-col items-start gap-2">
                            <span class="text-xs text-content-tertiary tabular-nums">
                                {{ selectedReport.reporter_name }} ({{ selectedReport.reporter_username }}) ·
                                {{ selectedReport.created_at ? formatDateTime(selectedReport.created_at) : '' }}
                            </span>

                            <div class="w-full space-y-4 rounded-lg border border-stroke bg-surface-muted/50 p-4">
                                <p v-if="selectedReport.note" class="text-base text-content">
                                    {{ selectedReport.note }}
                                </p>
                                <p v-else class="text-sm text-content-secondary">
                                    {{ bpdReports.detail.noNoteFallback }}
                                </p>

                                <!-- Perbandingan Hasil Ukur vs RAB -->
                                <div v-if="selectedReport.answers.length > 0" class="space-y-2">
                                    <p class="text-sm font-semibold text-content-secondary">
                                        {{ bpdReports.detail.measurementsHeading }}
                                    </p>
                                    <div class="flex flex-wrap gap-2">
                                        <div
                                            v-for="ans in selectedReport.answers"
                                            :key="ans.id"
                                            :class="[
                                                'inline-flex flex-wrap items-center gap-1.5 rounded-md border px-3 py-1.5 text-sm tabular-nums',
                                                ans.answer === 'mismatch'
                                                    ? 'border-negative-border bg-negative-subtle text-negative'
                                                    : ans.answer === 'match'
                                                      ? 'border-positive-border bg-positive-subtle text-positive'
                                                      : 'border-stroke bg-surface text-content-secondary',
                                            ]"
                                        >
                                            <span class="font-medium">{{ ans.measurement_name }}:</span>
                                            <template v-if="ans.answer === 'mismatch'">
                                                <span class="font-semibold">
                                                    {{
                                                        ans.measured_value !== null
                                                            ? `Ukur ${formatNumber(ans.measured_value)} ${ans.measured_unit ?? ''}`.trim()
                                                            : 'Tidak sesuai'
                                                    }}
                                                </span>
                                                <span v-if="ans.rab_value !== null" class="text-content-secondary">
                                                    → RAB {{ formatNumber(ans.rab_value) }} {{ ans.rab_unit ?? '' }}
                                                </span>
                                            </template>
                                            <template v-else-if="ans.answer === 'match'">
                                                <span class="font-semibold">{{ checkSpec.answers.match }}</span>
                                                <span v-if="ans.rab_value !== null" class="text-content-secondary">
                                                    ({{ formatNumber(ans.rab_value) }} {{ ans.rab_unit ?? '' }})
                                                </span>
                                            </template>
                                            <template v-else>
                                                <span>{{ checkSpec.answers.unmeasurable }}</span>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <!-- Foto Bukti Kamera dengan Geotag & Stempel Tanggal -->
                                <div v-if="selectedReport.photos.length > 0" class="space-y-2">
                                    <p class="text-sm font-semibold text-content-secondary">
                                        {{ bpdReports.detail.photosHeading(selectedReport.photos.length) }}
                                    </p>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <button
                                            v-for="photo in selectedReport.photos"
                                            :key="photo.id"
                                            type="button"
                                            class="group relative overflow-hidden rounded-lg border border-stroke bg-surface text-left transition-colors hover:border-primary"
                                            @click="openPhotoLightbox(selectedReport, photo)"
                                        >
                                            <div class="aspect-video w-full overflow-hidden bg-surface-muted">
                                                <img
                                                    :src="photo.url"
                                                    :alt="`Foto bukti ${photo.position} dari ${selectedReport.reporter_name}`"
                                                    loading="lazy"
                                                    class="h-full w-full object-cover"
                                                />
                                            </div>
                                            <div
                                                class="flex flex-wrap items-center justify-between gap-2 border-t border-stroke bg-surface px-3 py-2 text-xs text-content-secondary tabular-nums"
                                            >
                                                <span class="font-semibold text-content">
                                                    Foto #{{ photo.position }}
                                                </span>
                                                <span>
                                                    <template v-if="selectedReport.distance_m !== null">
                                                        GPS {{ Math.round(selectedReport.distance_m) }} m ·
                                                    </template>
                                                    {{
                                                        selectedReport.created_at
                                                            ? formatDate(selectedReport.created_at)
                                                            : ''
                                                    }}
                                                </span>
                                            </div>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Balasan Catatan Resmi BPD -->
                        <div
                            v-if="selectedReport.bpd_reply || selectedReport.is_verified"
                            class="flex flex-col items-end gap-1.5"
                        >
                            <span class="text-xs text-content-tertiary tabular-nums">
                                BPD {{ village.name }}
                                <template v-if="selectedReport.bpd_replied_at">
                                    · {{ formatDateTime(selectedReport.bpd_replied_at) }}
                                </template>
                            </span>

                            <div
                                class="w-full max-w-xl space-y-2 rounded-lg border border-stroke bg-primary-subtle p-4 text-sm text-content"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <Badge
                                        v-if="selectedReport.is_verified && isInvalidVerdict(selectedReport)"
                                        color="negative"
                                    >
                                        {{ bpdReports.status.verifiedInvalid
                                        }}<template v-if="selectedReport.invalid_reason">
                                            ({{ selectedReport.invalid_reason }})</template
                                        >
                                    </Badge>
                                    <Badge v-else-if="selectedReport.is_verified" color="positive">
                                        {{ bpdReports.status.verifiedValid }}
                                    </Badge>
                                    <Badge v-else color="info">{{ bpdReports.status.officialNote }}</Badge>
                                </div>

                                <p v-if="selectedReport.bpd_reply" class="text-sm text-content">
                                    {{ selectedReport.bpd_reply }}
                                </p>
                                <p v-else class="text-sm text-content-secondary">
                                    {{ bpdReports.detail.noReplyYet }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Action Bar Keputusan Verifikasi (Valid / Tidak Valid) -->
                    <div
                        v-if="selectedReport.is_verified"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-stroke bg-surface-subtle/60 px-6 py-4 text-sm text-content-secondary"
                    >
                        <span>
                            <strong class="font-semibold text-content">
                                {{ bpdReports.detail.verdictLockedPrefix }}
                            </strong>
                            Laporan ditandai
                            <strong>{{ isInvalidVerdict(selectedReport) ? 'tidak valid' : 'valid' }}</strong>
                            <template v-if="selectedReport.bpd_verified_at">
                                pada {{ formatDateTime(selectedReport.bpd_verified_at) }}
                            </template>
                            dan terkunci permanen.
                        </span>
                        <Badge :color="isInvalidVerdict(selectedReport) ? 'negative' : 'positive'">
                            {{ bpdReports.status.locked }}
                        </Badge>
                    </div>

                    <div v-else class="space-y-3 border-t border-stroke bg-surface-subtle/60 px-6 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="text-sm font-semibold text-content">
                                {{ bpdReports.detail.verdictQuestion }}
                            </span>
                            <div class="flex flex-wrap items-center gap-2">
                                <Button type="button" variant="secondary" size="sm" @click="startValid">
                                    {{ bpdReports.detail.markValid }}
                                </Button>
                                <Button type="button" variant="danger" size="sm" @click="openInvalidateDialog">
                                    {{ bpdReports.detail.markInvalid }}
                                </Button>
                            </div>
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

                    <!-- 4. Balas Pesan Pelapor (1x Catatan Resmi BPD, satu-satunya tombol Primary di layar) -->
                    <div
                        v-if="hasSentReply"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-stroke bg-surface-muted/50 px-6 py-4 text-sm text-content-secondary"
                    >
                        <span>
                            <strong class="font-semibold text-content">
                                {{ bpdReports.detail.replySentPrefix }}
                            </strong>
                            {{ bpdReports.detail.replySentHint }}
                        </span>
                        <Badge color="info">{{ bpdReports.detail.replySentBadge }}</Badge>
                    </div>

                    <div v-else class="space-y-4 border-t border-stroke bg-surface px-6 py-5">
                        <div class="space-y-2">
                            <p class="text-sm font-medium text-content-secondary">
                                {{ bpdReports.detail.quickTemplatesHeading }}
                            </p>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <button
                                    v-for="(tpl, idx) in quickReplyTemplates"
                                    :key="idx"
                                    type="button"
                                    class="flex min-h-11 flex-col items-start gap-0.5 rounded-md border border-stroke bg-surface-muted/40 p-3 text-left transition-colors hover:border-primary hover:bg-primary-subtle/40"
                                    @click="applyTemplate(tpl.text)"
                                >
                                    <span class="text-sm font-semibold text-content">{{ tpl.title }}</span>
                                    <span class="text-xs text-content-secondary">{{ tpl.subtitle }}</span>
                                </button>
                            </div>
                        </div>

                        <form class="space-y-2" @submit.prevent="submitReply">
                            <div class="flex items-center justify-between text-sm">
                                <label for="bpd-reply-input" class="font-medium text-content">
                                    {{ bpdReports.detail.replyLabel }}
                                </label>
                                <span class="text-xs text-content-tertiary tabular-nums">
                                    {{ bpdReports.detail.replyCounter }}
                                </span>
                            </div>
                            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                                <input
                                    id="bpd-reply-input"
                                    v-model="replyForm.reply"
                                    type="text"
                                    :placeholder="bpdReports.detail.replyPlaceholder"
                                    :aria-describedby="replyForm.errors.reply ? 'bpd-reply-error' : undefined"
                                    :class="[
                                        'h-11 flex-1 rounded-md border bg-surface px-3.5 text-base text-content placeholder:text-content-tertiary',
                                        replyForm.errors.reply ? 'border-negative-solid' : 'border-stroke-strong',
                                    ]"
                                />
                                <Button
                                    type="submit"
                                    variant="primary"
                                    :disabled="replyForm.reply.trim().length < 3"
                                    :loading="replyForm.processing"
                                >
                                    {{ bpdReports.detail.replySubmit }}
                                </Button>
                            </div>
                            <p v-if="replyForm.errors.reply" id="bpd-reply-error" class="text-sm text-negative">
                                {{ replyForm.errors.reply }}
                            </p>
                        </form>
                    </div>
                </section>

                <!-- KOLOM KANAN (4 Kolom): Daftar Semua Laporan & Profil Akun Google Pelapor -->
                <aside
                    class="flex flex-col overflow-hidden rounded-lg border border-stroke bg-surface lg:col-span-4"
                    aria-label="Daftar pelapor akun Google"
                >
                    <div class="space-y-3 border-b border-stroke p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold text-content">{{ bpdReports.listTitle }}</h2>
                            <Badge color="neutral">{{ bpdReports.listCount(filteredReports.length) }}</Badge>
                        </div>

                        <div>
                            <label for="inbox-project-select" class="block text-sm font-medium text-content">
                                {{ bpdReports.projectSelectLabel }}
                            </label>
                            <select
                                id="inbox-project-select"
                                v-model="selectedProjectFilter"
                                class="mt-1 h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content"
                            >
                                <option :value="0">{{ bpdReports.allProjectsOption(reports.length) }}</option>
                                <option v-for="proj in projects" :key="proj.id" :value="proj.id">
                                    {{ proj.name }} ({{ proj.reports_count }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="inbox-reporter-search" class="block text-sm font-medium text-content">
                                {{ bpdReports.searchLabel }}
                            </label>
                            <input
                                id="inbox-reporter-search"
                                v-model="searchQuery"
                                type="search"
                                :placeholder="bpdReports.searchPlaceholder"
                                class="mt-1 h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-sm text-content placeholder:text-content-tertiary"
                            />
                        </div>

                        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter status laporan">
                            <button
                                v-for="tab in statusFilterTabs"
                                :key="tab.key"
                                type="button"
                                :aria-pressed="statusFilter === tab.key"
                                :class="[
                                    'h-8 rounded-md border px-2.5 text-sm font-medium whitespace-nowrap transition-colors',
                                    statusFilter === tab.key
                                        ? 'border-primary bg-primary-subtle text-primary'
                                        : 'border-stroke bg-surface text-content-secondary hover:bg-surface-muted hover:text-content',
                                ]"
                                @click="statusFilter = tab.key"
                            >
                                {{ tab.label }}
                            </button>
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

                    <div v-else class="max-h-[680px] divide-y divide-stroke overflow-y-auto">
                        <button
                            v-for="item in filteredReports"
                            :key="item.id"
                            type="button"
                            :class="[
                                'flex w-full items-start gap-3 border-l-4 p-4 text-left transition-colors',
                                selectedReport?.id === item.id
                                    ? 'border-l-primary bg-primary-subtle/50'
                                    : 'border-l-transparent hover:bg-surface-muted/60',
                            ]"
                            @click="selectReport(item)"
                        >
                            <div class="relative mt-0.5 shrink-0">
                                <div
                                    :class="[
                                        'flex h-10 w-10 items-center justify-center rounded-full border text-xs font-bold',
                                        selectedReport?.id === item.id
                                            ? 'border-primary bg-primary text-content-inverse'
                                            : 'border-stroke bg-surface-muted text-content',
                                    ]"
                                >
                                    {{ item.reporter_initials }}
                                </div>
                                <span
                                    class="absolute -right-0.5 -bottom-0.5 flex h-4 w-4 items-center justify-center rounded-full border border-stroke bg-surface text-xs font-bold text-primary"
                                    title="Akun Google"
                                >
                                    G
                                </span>
                            </div>

                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span
                                        :class="[
                                            'truncate text-sm font-semibold',
                                            selectedReport?.id === item.id ? 'text-primary' : 'text-content',
                                        ]"
                                    >
                                        {{ item.reporter_name }}
                                    </span>
                                    <span class="shrink-0 text-xs text-content-tertiary tabular-nums">
                                        {{ item.created_at ? formatDate(item.created_at) : '' }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 text-xs text-content-tertiary">
                                    <span class="truncate font-medium text-content-secondary">
                                        {{ item.reporter_username }}
                                    </span>
                                    <span>·</span>
                                    <span>{{ item.reporter_label }}</span>
                                </div>

                                <p class="truncate text-sm font-medium text-content-secondary">
                                    {{ item.project_name }}
                                </p>

                                <div class="flex items-center justify-between gap-2 pt-1">
                                    <p class="truncate text-xs text-content-tertiary">
                                        {{ item.note || `${reportType[item.kind]} (${item.answers.length} ukuran)` }}
                                    </p>

                                    <Badge v-if="item.is_new" color="info">{{ bpdReports.status.new }}</Badge>
                                    <Badge v-else-if="item.is_verified && isInvalidVerdict(item)" color="negative">
                                        {{ bpdReports.status.invalid }}
                                    </Badge>
                                    <Badge v-else-if="item.is_verified" color="positive">
                                        {{ bpdReports.status.valid }}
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

        <!-- Dialog Konfirmasi Tandai Tidak Valid -->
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
                    Pilih atau tulis alasan mengapa laporan dari
                    <strong class="font-semibold text-content">{{ selectedReport.reporter_name }}</strong> tidak
                    dihitung dalam ambang siklus BPD. Status ini tidak dapat dibatalkan.
                </p>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="preset in invalidReasonPresets"
                        :key="preset"
                        type="button"
                        :class="[
                            'h-8 rounded-md border px-3 text-sm font-medium whitespace-nowrap transition-colors',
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

        <!-- Dialog Lightbox Foto Bukti Laporan Warga -->
        <Dialog
            :open="activeLightboxPhoto !== null"
            :title="activeLightboxPhoto?.label ?? ''"
            @close="closePhotoLightbox"
        >
            <div v-if="activeLightboxPhoto" class="space-y-3">
                <div class="flex flex-wrap items-center gap-2 text-sm text-content-secondary tabular-nums">
                    <Badge v-if="activeLightboxPhoto.distance_m !== null" color="info">
                        GPS {{ Math.round(activeLightboxPhoto.distance_m) }} m
                    </Badge>
                    <span v-if="activeLightboxPhoto.created_at">
                        Waktu unggah: {{ formatDateTime(activeLightboxPhoto.created_at) }}
                    </span>
                </div>

                <div
                    class="flex items-center justify-center overflow-hidden rounded-lg border border-stroke bg-surface-muted p-2"
                >
                    <img
                        :src="activeLightboxPhoto.url"
                        :alt="activeLightboxPhoto.label"
                        class="max-h-[65vh] w-auto max-w-full rounded-md object-contain"
                    />
                </div>
            </div>

            <template #actions>
                <Button type="button" variant="secondary" @click="closePhotoLightbox">
                    {{ bpdReports.detail.closePreview }}
                </Button>
            </template>
        </Dialog>
    </AppLayout>
</template>
