<script setup lang="ts">
// Halaman Detail proyek (/desa/projects/{id}). docs/DESIGN.md §§8.12-8.17, §9.2, §9.5, §12.
// - Header (§8.12): breadcrumb (Proyek / Nama proyek), H1 text-2xl + Badge status, metadata satu baris,
//   dua tombol secondary h-9 dengan ikon 16 px (di HP 1 tombol + menu titik tiga).
// - Tabs (§8.12): garis bawah aktif primary, chip jumlah, nama tab pendek tanpa kata "Ubah", navigasi panah.
// - Tab 1 ("Progres dan foto"): ProgressPanel dengan ProgressSlider, FileDropzone, dan PhotoGallery.

import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/dashboard/CardHeader.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Tabs, { type TabItem } from '@/components/ui/Tabs.vue';
import ChangeHistory, { type ProjectChangeItem } from '@/features/project/ChangeHistory.vue';
import ItemChangeForm, { type ProjectAuditItem } from '@/features/project/ItemChangeForm.vue';
import MeasurementChangeForm, { type ProjectMeasurementItem } from '@/features/project/MeasurementChangeForm.vue';
import ProgressPanel from '@/features/project/ProgressPanel.vue';
import PemdesLayout from '@/layouts/PemdesLayout.vue';
import { projectManage, projectType } from '@/lib/labels';
import type { PriceStandardItem } from '@/types/audit';

interface PhotoData {
    id: number;
    url: string;
    created_at: string;
}

interface ProjectData {
    id: number;
    name: string;
    slug: string;
    type: string;
    fund_source: string;
    year: number;
    lat: number | string;
    lng: number | string;
    progress_pct: number;
    public_status: 'none' | 'in_review' | 'reviewed';
    is_published: boolean;
    published_at: string | null;
    created_at: string;
    audit: {
        id: number;
        status: string;
        file_path: string;
        written_total_rp: number;
        items: ProjectAuditItem[];
    } | null;
    measurements: ProjectMeasurementItem[];
    progress_photos: PhotoData[];
    changes: ProjectChangeItem[];
    village: {
        id: number;
        name: string;
        slug?: string;
        regency: string;
    };
}

interface Props {
    project: ProjectData;
    standards: PriceStandardItem[];
}

const props = defineProps<Props>();

type ManageTab = 'progress' | 'items' | 'measurements' | 'gps' | 'changes';
const activeTab = ref<ManageTab>('progress');
const mobileActionsOpen = ref(false);
const showDeleteDraftDialog = ref(false);
const isDeletingDraft = ref(false);

const isFrozen = computed(() => props.project.public_status === 'in_review');

const projectTypeLabel = computed(
    () => projectType[props.project.type as keyof typeof projectType] ?? props.project.type,
);

const tabs = computed<TabItem[]>(() => [
    { id: 'progress', label: projectManage.tabs.progress, controlsId: 'panel-progress' },
    {
        id: 'items',
        label: projectManage.tabs.items,
        count: props.project.audit?.items.length ?? 0,
        controlsId: 'panel-items',
    },
    {
        id: 'measurements',
        label: projectManage.tabs.measurements,
        count: props.project.measurements.length,
        controlsId: 'panel-measurements',
    },
    { id: 'gps', label: projectManage.tabs.gps, controlsId: 'panel-gps' },
    {
        id: 'changes',
        label: projectManage.tabs.changes,
        count: props.project.changes.length,
        controlsId: 'panel-changes',
    },
]);

function handleTabChange(nextId: string): void {
    activeTab.value = nextId as ManageTab;
}

const gpsForm = useForm({
    lat: String(props.project.lat),
    lng: String(props.project.lng),
    reason: '',
});

const gpsHasChanges = computed(
    () =>
        gpsForm.lat !== String(props.project.lat) ||
        gpsForm.lng !== String(props.project.lng) ||
        gpsForm.reason.trim() !== '',
);

const gpsDisabledReason = computed<string | null>(() => {
    if (isFrozen.value) {
        return projectManage.gps.disabledFrozen;
    }
    if (gpsForm.reason.trim() === '') {
        return projectManage.gps.disabledNeedReason;
    }
    return null;
});

function submitGpsChange(): void {
    if (isFrozen.value) {
        return;
    }
    gpsForm.post(`/desa/projects/${props.project.id}/cco/gps`, {
        preserveScroll: true,
        onSuccess: () => {
            gpsForm.reason = '';
        },
    });
}

function confirmDeleteDraft(): void {
    if (props.project.is_published) {
        return;
    }
    isDeletingDraft.value = true;
    router.delete(`/desa/projects/${props.project.id}`, {
        onFinish: () => {
            isDeletingDraft.value = false;
            showDeleteDraftDialog.value = false;
        },
    });
}

function handleDocumentClick(event: MouseEvent): void {
    const target = event.target as HTMLElement | null;
    if (!target?.closest('[data-header-overflow]')) {
        mobileActionsOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
});
</script>

<template>
    <PemdesLayout :village="project.village" active-nav="projects" :show-topbar="false">
        <Head :title="`${project.name} · ${projectManage.breadcrumbParent}`" />

        <div class="space-y-6">
            <!-- Header Detail proyek (§8.12) -->
            <header class="space-y-3">
                <nav aria-label="Jejak halaman" class="flex items-center gap-2 text-sm text-content-secondary">
                    <Link href="/desa/projects" class="transition-colors duration-150 hover:text-primary">
                        {{ projectManage.breadcrumbParent }}
                    </Link>
                    <span aria-hidden="true">/</span>
                    <span class="truncate font-medium text-content">{{ project.name }}</span>
                </nav>

                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-2xl font-semibold text-content">
                                {{ project.name }}
                            </h1>
                            <Badge :color="project.is_published ? 'positive' : 'neutral'">
                                {{ project.is_published ? projectManage.statusPublished : projectManage.statusDraft }}
                            </Badge>
                            <Badge v-if="project.public_status === 'in_review'" color="warning">
                                {{ projectManage.statusInReview }}
                            </Badge>
                            <Badge v-else-if="project.public_status === 'reviewed'" color="info">
                                {{ projectManage.statusReviewed }}
                            </Badge>
                        </div>

                        <p class="text-sm text-content-secondary">
                            {{ projectTypeLabel }} · {{ projectManage.yearPrefix }} {{ project.year }} ·
                            {{ project.fund_source }}
                        </p>
                    </div>

                    <!-- Header action buttons: h-9 secondary with 16 px icons (mobile: 1 button + three-dot menu) -->
                    <div class="flex shrink-0 items-center gap-2">
                        <template v-if="project.is_published">
                            <Link
                                :href="`/projects/${project.id}/qr`"
                                class="inline-flex h-9 items-center justify-center gap-2 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted"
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
                                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"
                                    />
                                </svg>
                                <span>{{ projectManage.actions.printQr }}</span>
                            </Link>

                            <!-- Desktop second button -->
                            <Link
                                :href="`/p/${project.slug}`"
                                class="hidden h-9 items-center justify-center gap-2 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted sm:inline-flex"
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
                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"
                                    />
                                </svg>
                                <span>{{ projectManage.actions.viewPublic }}</span>
                            </Link>

                            <!-- Mobile three-dot overflow menu -->
                            <div class="relative sm:hidden" data-header-overflow>
                                <button
                                    type="button"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-stroke-strong bg-surface text-content transition-colors duration-150 hover:bg-surface-muted"
                                    :aria-label="projectManage.actions.moreActions"
                                    :aria-expanded="mobileActionsOpen"
                                    @click.stop="mobileActionsOpen = !mobileActionsOpen"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <circle cx="10" cy="4" r="1.5" />
                                        <circle cx="10" cy="10" r="1.5" />
                                        <circle cx="10" cy="16" r="1.5" />
                                    </svg>
                                </button>

                                <div
                                    v-if="mobileActionsOpen"
                                    class="absolute right-0 z-20 mt-1.5 min-w-48 rounded-lg border border-stroke bg-surface py-1 shadow-sm"
                                    role="menu"
                                >
                                    <Link
                                        :href="`/p/${project.slug}`"
                                        role="menuitem"
                                        class="flex items-center gap-2 px-3 py-2 text-sm text-content transition-colors duration-150 hover:bg-surface-muted"
                                        @click="mobileActionsOpen = false"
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
                                                d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"
                                            />
                                        </svg>
                                        <span>{{ projectManage.actions.viewPublic }}</span>
                                    </Link>
                                </div>
                            </div>
                        </template>

                        <Button
                            v-else
                            type="button"
                            variant="ghost-danger"
                            size="sm"
                            @click="showDeleteDraftDialog = true"
                        >
                            {{ projectManage.actions.deleteDraft }}
                        </Button>
                    </div>
                </div>
            </header>

            <!-- Freeze Notice while in BPD review -->
            <Alert v-if="isFrozen" color="warning" :title="projectManage.freezeNotice.title">
                {{ projectManage.freezeNotice.body }}
            </Alert>

            <!-- Tabs (§8.12) -->
            <Tabs
                :model-value="activeTab"
                :items="tabs"
                :aria-label="projectManage.tabs.ariaLabel"
                @update:model-value="handleTabChange"
            />

            <!-- Tab 1: Progress & Photos -->
            <div v-if="activeTab === 'progress'" id="panel-progress" role="tabpanel" aria-labelledby="tab-progress">
                <ProgressPanel
                    :project-id="project.id"
                    :current-progress-pct="project.progress_pct"
                    :photos="project.progress_photos"
                />
            </div>

            <!-- Tab 2: Item Changes -->
            <div v-else-if="activeTab === 'items'" id="panel-items" role="tabpanel" aria-labelledby="tab-items">
                <ItemChangeForm
                    :project-id="project.id"
                    :written-total-rp="project.audit?.written_total_rp ?? 0"
                    :items="project.audit?.items ?? []"
                    :standards="standards"
                    :is-frozen="isFrozen"
                />
            </div>

            <!-- Tab 3: Measurement Changes -->
            <div
                v-else-if="activeTab === 'measurements'"
                id="panel-measurements"
                role="tabpanel"
                aria-labelledby="tab-measurements"
            >
                <MeasurementChangeForm
                    :project-id="project.id"
                    :measurements="project.measurements"
                    :is-frozen="isFrozen"
                />
            </div>

            <!-- Tab 4: GPS Location Change (two-column form card §8.13) -->
            <div v-else-if="activeTab === 'gps'" id="panel-gps" role="tabpanel" aria-labelledby="tab-gps">
                <Card padding="app">
                    <CardHeader :title="projectManage.gps.title" :subtitle="projectManage.gps.subtitle" />

                    <form class="space-y-6" @submit.prevent="submitGpsChange">
                        <div class="grid grid-cols-1 gap-8 lg:grid-cols-5">
                            <div class="space-y-3 lg:col-span-2">
                                <h3 class="text-sm font-semibold text-content">
                                    {{ projectManage.gps.tipsHeading }}
                                </h3>
                                <p class="text-sm text-content-secondary">
                                    {{ projectManage.gps.tipsBody }}
                                </p>
                                <a
                                    :href="`https://www.google.com/maps?q=${project.lat},${project.lng}`"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
                                >
                                    <span>{{ projectManage.gps.openMaps }}</span>
                                </a>
                            </div>

                            <div class="space-y-4 lg:col-span-3">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="gps-lat" class="block text-sm font-medium text-content">
                                            {{ projectManage.gps.latLabel }}
                                            <span class="font-normal text-content-secondary">(wajib)</span>
                                        </label>
                                        <input
                                            id="gps-lat"
                                            v-model="gpsForm.lat"
                                            type="text"
                                            required
                                            :disabled="isFrozen"
                                            class="mt-1.5 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content tabular-nums disabled:bg-surface-muted"
                                        />
                                        <p v-if="gpsForm.errors.lat" class="mt-1 text-sm text-negative">
                                            {{ gpsForm.errors.lat }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="gps-lng" class="block text-sm font-medium text-content">
                                            {{ projectManage.gps.lngLabel }}
                                            <span class="font-normal text-content-secondary">(wajib)</span>
                                        </label>
                                        <input
                                            id="gps-lng"
                                            v-model="gpsForm.lng"
                                            type="text"
                                            required
                                            :disabled="isFrozen"
                                            class="mt-1.5 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content tabular-nums disabled:bg-surface-muted"
                                        />
                                        <p v-if="gpsForm.errors.lng" class="mt-1 text-sm text-negative">
                                            {{ gpsForm.errors.lng }}
                                        </p>
                                    </div>
                                </div>

                                <div>
                                    <label for="gps-reason" class="block text-sm font-medium text-content">
                                        {{ projectManage.gps.reasonLabel }}
                                        <span class="font-normal text-content-secondary">(wajib)</span>
                                    </label>
                                    <input
                                        id="gps-reason"
                                        v-model="gpsForm.reason"
                                        type="text"
                                        required
                                        :disabled="isFrozen"
                                        :placeholder="projectManage.gps.reasonPlaceholder"
                                        class="mt-1.5 block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary disabled:bg-surface-muted"
                                    />
                                    <p v-if="gpsForm.errors.reason" class="mt-1 text-sm text-negative">
                                        {{ gpsForm.errors.reason }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex flex-col gap-3 border-t border-stroke pt-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="space-y-1 text-sm">
                                <p class="flex items-center gap-2 font-medium text-content-secondary">
                                    <span
                                        :class="[
                                            'h-2 w-2 shrink-0 rounded-full',
                                            gpsHasChanges ? 'bg-warning-solid' : 'bg-stroke-strong',
                                        ]"
                                        aria-hidden="true"
                                    />
                                    <span>
                                        {{
                                            gpsHasChanges
                                                ? projectManage.progress.statusUnsaved
                                                : projectManage.progress.statusUnchanged
                                        }}
                                    </span>
                                </p>
                                <p v-if="gpsDisabledReason" class="text-sm text-content-secondary">
                                    {{ gpsDisabledReason }}
                                </p>
                            </div>

                            <div class="flex shrink-0 justify-end">
                                <Button
                                    type="submit"
                                    variant="primary"
                                    :loading="gpsForm.processing"
                                    :disabled="isFrozen || gpsForm.processing || !gpsForm.reason.trim()"
                                >
                                    {{ gpsForm.processing ? projectManage.gps.submitting : projectManage.gps.submit }}
                                </Button>
                            </div>
                        </div>
                    </form>
                </Card>
            </div>

            <!-- Tab 5: Change History -->
            <div v-else id="panel-changes" role="tabpanel" aria-labelledby="tab-changes">
                <ChangeHistory :changes="project.changes" />
            </div>
        </div>

        <!-- Delete Draft Confirmation Dialog (§8.9) -->
        <Dialog
            :open="showDeleteDraftDialog"
            :title="projectManage.deleteDraftDialog.title"
            persistent
            @close="showDeleteDraftDialog = false"
        >
            <p class="text-sm text-content-secondary">
                {{ projectManage.deleteDraftDialog.body(project.name) }}
            </p>
            <template #actions>
                <Button type="button" variant="secondary" @click="showDeleteDraftDialog = false">
                    {{ projectManage.deleteDraftDialog.cancel }}
                </Button>
                <Button type="button" variant="danger" :loading="isDeletingDraft" @click="confirmDeleteDraft">
                    {{ projectManage.deleteDraftDialog.confirm }}
                </Button>
            </template>
        </Dialog>
    </PemdesLayout>
</template>
