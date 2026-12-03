<script setup lang="ts">
// Halaman "Periksa rincian RAB" (/audits/{id}). docs/DESIGN.md §§7.4, 8.8-8.10, 9.2, 9.5, 10.
// - PageHeader: H1 "Periksa rincian RAB" + kalimat fungsi (§9.2).
// - Grid 12 kolom: pratinjau dokumen asli (sticky) di kiri; TotalCheck (SummaryList + Checkbox 44px)
//   dan AuditItemsTable (ReviewTable 25 baris/halaman) di kanan.
// - StickyActionBar di bawah dengan pb-24 pada konten halaman agar baris terakhir tidak tertimpa.
// - Aksi hapus berkas memakai ghost-danger + Dialog konfirmasi.

import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import PageHeader from '@/components/ui/dashboard/PageHeader.vue';
import Dialog from '@/components/ui/Dialog.vue';
import AuditItemsTable from '@/features/audit/AuditItemsTable.vue';
import DocumentViewer from '@/features/audit/DocumentViewer.vue';
import PublishBar from '@/features/audit/PublishBar.vue';
import ReadingStatus from '@/features/audit/ReadingStatus.vue';
import TotalCheck from '@/features/audit/TotalCheck.vue';
import PublishSuccessModal, { type PublishedProjectData } from '@/features/project/PublishSuccessModal.vue';
import PublishWizardModal from '@/features/project/PublishWizardModal.vue';
import PemdesLayout from '@/layouts/PemdesLayout.vue';
import { formatDate } from '@/lib/format';
import { auditReview } from '@/lib/labels';
import type { AuditItemData, AuditItemFormPayload, AuditSummary, PriceStandardItem } from '@/types/audit';

interface Props {
    audit: {
        id: number;
        status: string;
        source: string;
        file_path: string | null;
        file_name: string;
        file_url: string | null;
        written_total_rp: number | null;
        total_ack: boolean;
        read_ms?: number | null;
        error_code?: string | null;
        created_at: string | null;
    };
    items: AuditItemData[];
    summary: AuditSummary;
    project: {
        id: number;
        slug: string;
        name: string;
        type: string;
        description?: string | null;
        fund_source: string;
        year: number;
        lat: string | null;
        lng: string | null;
        is_published: boolean;
        measurements: Array<{
            name: string;
            value: string;
            unit: string;
            how_to: string | null;
            origin: string;
        }>;
    } | null;
    village: {
        id: number;
        name: string;
        slug: string;
        regency: string;
    };
    priceStandards: PriceStandardItem[];
    types: Array<{ value: string; label: string }>;
    templates: Record<string, Array<{ name: string; unit: string; default_value: string; how_to: string }>>;
    fundSources: string[];
}

const props = defineProps<Props>();
const page = usePage();

// Polling for audit reading status
let pollTimer: ReturnType<typeof setInterval> | null = null;
const pollSeconds = ref(0);

function startPolling(): void {
    if (pollTimer) {
        return;
    }
    pollSeconds.value = 0;
    pollTimer = setInterval(() => {
        pollSeconds.value += 2;
        if (props.audit.status !== 'reading' || pollSeconds.value >= 180) {
            stopPolling();
            return;
        }
        router.reload({
            only: ['audit', 'items', 'summary', 'project'],
        });
    }, 2000);
}

function stopPolling(): void {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

watch(
    () => props.audit.status,
    (newStatus) => {
        if (newStatus === 'reading') {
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

const isEditableAudit = computed(() => props.audit.status !== 'published' && !props.project?.is_published);

const sourceLabel = computed(() => {
    if (props.audit.source === 'ocr_ai' || props.audit.source === 'ocr') {
        return auditReview.sourceLabels.ocr;
    }
    if (props.audit.source === 'demo_sample') {
        return auditReview.sourceLabels.demo_sample;
    }
    return auditReview.sourceLabels.upload;
});

// Retry reading
const isRetrying = ref(false);
function retryReading(): void {
    isRetrying.value = true;
    router.post(
        `/audits/${props.audit.id}/retry`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isRetrying.value = false;
            },
        },
    );
}

// Replace & delete file
const replaceFileInputRef = ref<HTMLInputElement | null>(null);
const isReplacingFile = ref(false);

function triggerReplaceFile(): void {
    if (replaceFileInputRef.value) {
        replaceFileInputRef.value.value = '';
        replaceFileInputRef.value.click();
    }
}

function handleReplaceFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) {
        return;
    }

    isReplacingFile.value = true;
    router.post(
        `/audits/${props.audit.id}/replace-file`,
        { file },
        {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                isReplacingFile.value = false;
            },
        },
    );
}

const showDeleteAuditDialog = ref(false);
const isDeletingAudit = ref(false);

function confirmDeleteAudit(): void {
    isDeletingAudit.value = true;
    router.delete(`/audits/${props.audit.id}`, {
        onFinish: () => {
            isDeletingAudit.value = false;
            showDeleteAuditDialog.value = false;
        },
    });
}

// Acknowledge written total vs calculated total difference (F3)
const isAckingTotal = ref(false);
function ackTotal(): void {
    isAckingTotal.value = true;
    router.post(
        `/audits/${props.audit.id}/ack-total`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isAckingTotal.value = false;
            },
        },
    );
}

// Add / edit / confirm / delete items
const isAddModalOpen = ref(false);
const isSubmittingAdd = ref(false);
const isSubmittingEdit = ref(false);

function handleAddItem(payload: AuditItemFormPayload): void {
    isSubmittingAdd.value = true;
    router.post(`/audits/${props.audit.id}/items`, payload, {
        preserveScroll: true,
        onFinish: () => {
            isSubmittingAdd.value = false;
            isAddModalOpen.value = false;
        },
    });
}

function handleEditItem(itemId: number, payload: AuditItemFormPayload): void {
    isSubmittingEdit.value = true;
    router.patch(`/audits/${props.audit.id}/items/${itemId}`, payload, {
        preserveScroll: true,
        onFinish: () => {
            isSubmittingEdit.value = false;
        },
    });
}

function confirmItem(item: AuditItemData): void {
    router.post(
        `/audits/${props.audit.id}/items/${item.id}/confirm`,
        {},
        {
            preserveScroll: true,
        },
    );
}

function deleteItem(item: AuditItemData): void {
    router.delete(`/audits/${props.audit.id}/items/${item.id}`, {
        preserveScroll: true,
    });
}

// Modals
const isWizardOpen = ref(false);
const isSuccessOpen = ref(false);
const publishedProjectData = ref<PublishedProjectData | null>(null);

watch(
    () => page.props.flash?.published_project as PublishedProjectData | undefined,
    (flashProject) => {
        if (flashProject) {
            publishedProjectData.value = flashProject;
            isSuccessOpen.value = true;
        }
    },
    { immediate: true },
);
</script>

<template>
    <PemdesLayout :village="village" active-nav="audits">
        <Head :title="`${auditReview.title} · ${village.name}`" />

        <PageHeader
            :title="auditReview.title"
            :description="auditReview.description"
            :breadcrumbs="[{ label: 'Ringkasan', href: '/desa' }, { label: auditReview.title }]"
        >
            <template #actions>
                <input
                    ref="replaceFileInputRef"
                    type="file"
                    accept=".pdf,application/pdf,image/jpeg,image/png,image/jpg"
                    class="hidden"
                    @change="handleReplaceFileChange"
                />

                <div v-if="isEditableAudit" class="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        :loading="isReplacingFile"
                        @click="triggerReplaceFile"
                    >
                        {{
                            isReplacingFile ? auditReview.fileCard.replacingAction : auditReview.fileCard.replaceAction
                        }}
                    </Button>

                    <Button
                        type="button"
                        variant="ghost-danger"
                        size="sm"
                        :loading="isDeletingAudit"
                        @click="showDeleteAuditDialog = true"
                    >
                        {{ isDeletingAudit ? auditReview.fileCard.deletingAction : auditReview.fileCard.deleteAction }}
                    </Button>
                </div>
            </template>
        </PageHeader>

        <!-- Content wrapper with pb-24 so StickyActionBar never covers the last row (§8.10) -->
        <div class="space-y-6 pb-24">
            <!-- Document metadata strip -->
            <p class="text-sm text-content-secondary tabular-nums">
                <span class="font-medium text-content">{{ audit.file_name }}</span>
                · {{ audit.created_at ? formatDate(audit.created_at) : 'Hari ini' }} · {{ sourceLabel }}
                <template v-if="audit.read_ms"> · {{ (audit.read_ms / 1000).toFixed(1) }} dtk </template>
            </p>

            <!-- Flash Success -->
            <Alert v-if="page.props.flash?.success" color="positive">
                {{ page.props.flash.success }}
            </Alert>

            <!-- Dual-view Workspace (DESIGN.md §7.4 & §10) -->
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <!-- Left Panel: Original Document (sticky on desktop) -->
                <div class="lg:sticky lg:top-20 lg:col-span-5">
                    <DocumentViewer :file-name="audit.file_name" :file-url="audit.file_url" />
                </div>

                <!-- Right Panel: Status / TotalCheck / ReviewTable -->
                <div class="space-y-6 lg:col-span-7">
                    <ReadingStatus
                        v-if="audit.status === 'reading' || audit.status === 'read_failed'"
                        :status="audit.status"
                        :regency="village.regency"
                        :poll-seconds="pollSeconds"
                        :error-code="audit.error_code"
                        :is-editable="isEditableAudit"
                        :is-retrying="isRetrying"
                        :is-replacing-file="isReplacingFile"
                        @retry="retryReading"
                        @replace-file="triggerReplaceFile"
                        @add-manual="isAddModalOpen = true"
                    />

                    <template v-else>
                        <TotalCheck
                            :written-total-rp="audit.written_total_rp"
                            :calculated-total-rp="summary.total_calculated_rp"
                            :diff-rp="summary.total_diff_rp"
                            :is-match="summary.is_total_match"
                            :total-ack="audit.total_ack"
                            :is-acking="isAckingTotal"
                            @ack-total="ackTotal"
                        />

                        <AuditItemsTable
                            v-model:is-add-modal-open="isAddModalOpen"
                            :items="items"
                            :summary="summary"
                            :price-standards="priceStandards"
                            :is-editable="isEditableAudit"
                            :is-submitting-add="isSubmittingAdd"
                            :is-submitting-edit="isSubmittingEdit"
                            @confirm-item="confirmItem"
                            @delete-item="deleteItem"
                            @submit-add="handleAddItem"
                            @submit-edit="handleEditItem"
                            @open-wizard="isWizardOpen = true"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- StickyActionBar (§8.10) -->
        <PublishBar
            v-if="audit.status !== 'reading' && audit.status !== 'read_failed'"
            :summary="summary"
            :project="project"
            @open-wizard="isWizardOpen = true"
        />

        <!-- Delete Audit Confirmation Dialog (§8.9) -->
        <Dialog
            :open="showDeleteAuditDialog"
            :title="auditReview.fileCard.deleteDialogTitle"
            persistent
            @close="showDeleteAuditDialog = false"
        >
            <p class="text-sm text-content-secondary">
                {{ auditReview.fileCard.deleteDialogBody(audit.file_name) }}
            </p>
            <template #actions>
                <Button type="button" variant="secondary" @click="showDeleteAuditDialog = false">
                    {{ auditReview.row.cancel }}
                </Button>
                <Button type="button" variant="danger" :loading="isDeletingAudit" @click="confirmDeleteAudit">
                    {{ auditReview.fileCard.deleteDialogConfirm }}
                </Button>
            </template>
        </Dialog>

        <!-- Publish Wizard Modal -->
        <PublishWizardModal
            :open="isWizardOpen"
            :audit-id="audit.id"
            :initial-data="project"
            :written-total-rp="audit.written_total_rp ?? summary.total_calculated_rp"
            :total-items="summary.total_items"
            :types="types"
            :templates="templates"
            :fund-sources="fundSources"
            :village="village"
            :items="items"
            :summary="summary"
            @close="isWizardOpen = false"
        />

        <!-- Success & QR Poster Modal -->
        <PublishSuccessModal
            :open="isSuccessOpen"
            :project="publishedProjectData"
            :village-name="village.name"
            :village-regency="village.regency"
            @close="isSuccessOpen = false"
        />
    </PemdesLayout>
</template>
