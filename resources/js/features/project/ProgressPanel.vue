<script setup lang="ts">
// ProgressPanel: tab "Progres dan foto" on Detail proyek.
// docs/DESIGN.md §§8.13, 8.14, 8.15, 8.16, 9.5, 12.
// - Two-column desktop form card (2/5 explanation & tips, 3/5 ProgressSlider + FileDropzone).
// - Card footer with border-t: left change status & disabled reason, right primary submit button (h-10).
// - Positive Alert above card on save (auto-dismiss in 6s or manual close).
// - PhotoGallery below with 2/3/4 col aspect-[4/3] grid, lightbox, and EmptyState.

import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/dashboard/CardHeader.vue';
import FileDropzone from '@/components/ui/FileDropzone.vue';
import PhotoGallery, { type GalleryPhoto } from '@/components/ui/PhotoGallery.vue';
import ProgressSlider from '@/components/ui/ProgressSlider.vue';
import { formatNumber } from '@/lib/format';
import { projectManage } from '@/lib/labels';

interface PhotoData {
    id: number;
    url: string;
    created_at: string;
}

interface Props {
    projectId: number;
    currentProgressPct: number;
    photos: PhotoData[];
}

const props = defineProps<Props>();

const progressForm = useForm({
    progress_pct: props.currentProgressPct,
    photos: [] as File[],
    decrease_reason: '',
});

const savedMessage = ref<string | null>(null);
let dismissTimer: ReturnType<typeof setTimeout> | null = null;

function clearDismissTimer(): void {
    if (dismissTimer) {
        clearTimeout(dismissTimer);
        dismissTimer = null;
    }
}

function showSavedMessage(pct: number, photoCount: number): void {
    clearDismissTimer();
    savedMessage.value = projectManage.progress.savedNotice(pct, photoCount);
    dismissTimer = setTimeout(() => {
        savedMessage.value = null;
        dismissTimer = null;
    }, 6000);
}

onBeforeUnmount(() => {
    clearDismissTimer();
});

const isDecrease = computed(() => progressForm.progress_pct < props.currentProgressPct);

const hasUnsavedChanges = computed(
    () =>
        progressForm.progress_pct !== props.currentProgressPct ||
        progressForm.photos.length > 0 ||
        progressForm.decrease_reason.trim() !== '',
);

const disabledReason = computed<string | null>(() => {
    if (progressForm.processing) {
        return null;
    }
    if (progressForm.photos.length === 0) {
        return projectManage.progress.disabledNeedPhoto;
    }
    if (isDecrease.value && progressForm.decrease_reason.trim() === '') {
        return projectManage.progress.disabledNeedReason;
    }
    return null;
});

const isSubmitDisabled = computed(() => progressForm.processing || disabledReason.value !== null);

const galleryPhotos = computed<GalleryPhoto[]>(() =>
    props.photos.map((photo, index) => ({
        id: photo.id,
        url: photo.url,
        created_at: photo.created_at,
        alt: `Foto dokumentasi lapangan ${index + 1}`,
    })),
);

function focusDropzone(): void {
    const el = document.getElementById('project-progress-photos');
    el?.focus();
    el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function submitProgress(): void {
    if (isSubmitDisabled.value) {
        return;
    }

    const submittedPct = progressForm.progress_pct;
    const submittedPhotosCount = progressForm.photos.length;

    progressForm.post(`/projects/${props.projectId}/progress`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            progressForm.photos = [];
            progressForm.decrease_reason = '';
            showSavedMessage(submittedPct, submittedPhotosCount);
        },
    });
}
</script>

<template>
    <div class="space-y-6">
        <!-- Positive Alert after saving (auto-hides in 6s or manual close, §8.13) -->
        <Alert v-if="savedMessage" color="positive">
            <div class="flex items-center justify-between gap-3">
                <span>{{ savedMessage }}</span>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-positive transition-colors duration-150 hover:bg-surface/60"
                    :aria-label="projectManage.progress.closeNotice"
                    @click="
                        clearDismissTimer();
                        savedMessage = null;
                    "
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </Alert>

        <!-- Form Card: two columns on desktop (2/5 explanation, 3/5 inputs; §8.13) -->
        <Card padding="app">
            <CardHeader :title="projectManage.progress.title" :subtitle="projectManage.progress.subtitle" />

            <form class="space-y-6" @submit.prevent="submitProgress">
                <div class="grid grid-cols-1 gap-8 lg:grid-cols-5">
                    <!-- Left column (2/5): tips and current progress context -->
                    <div class="space-y-4 lg:col-span-2">
                        <div class="space-y-1.5">
                            <h3 class="text-sm font-semibold text-content">
                                {{ projectManage.progress.tipsHeading }}
                            </h3>
                            <p class="text-sm text-content-secondary">
                                {{ projectManage.progress.tipsBody }}
                            </p>
                        </div>

                        <div class="border-t border-stroke pt-4">
                            <p class="text-sm text-content-secondary">
                                {{ projectManage.progress.currentSavedLabel }}
                            </p>
                            <p class="mt-1 text-xl font-bold text-content tabular-nums">
                                {{ formatNumber(currentProgressPct) }}%
                            </p>
                        </div>
                    </div>

                    <!-- Right column (3/5): ProgressSlider + conditional decrease reason + FileDropzone -->
                    <div class="space-y-6 lg:col-span-3">
                        <div>
                            <ProgressSlider
                                id="progress-pct"
                                v-model="progressForm.progress_pct"
                                :label="projectManage.progress.sliderLabel"
                                :start-label="projectManage.progress.sliderStart"
                                :end-label="projectManage.progress.sliderEnd"
                                :disabled="progressForm.processing"
                            />
                            <p v-if="progressForm.errors.progress_pct" class="mt-1.5 text-sm text-negative">
                                {{ progressForm.errors.progress_pct }}
                            </p>
                        </div>

                        <!-- Decrease reason (only shown when progress decreases) -->
                        <div
                            v-if="isDecrease"
                            class="space-y-2 rounded-lg border border-warning-border bg-warning-subtle p-4"
                        >
                            <label for="decrease-reason" class="block text-sm font-semibold text-warning">
                                {{ projectManage.progress.decreaseHeading }}
                                <span class="font-normal text-content-secondary">(wajib)</span>
                            </label>
                            <p class="text-sm text-content-secondary tabular-nums">
                                {{ projectManage.progress.decreaseHint(currentProgressPct, progressForm.progress_pct) }}
                            </p>
                            <input
                                id="decrease-reason"
                                v-model="progressForm.decrease_reason"
                                type="text"
                                required
                                :placeholder="projectManage.progress.decreasePlaceholder"
                                class="block h-11 w-full rounded-md border border-stroke-strong bg-surface px-3 text-base text-content placeholder:text-content-tertiary"
                            />
                            <p v-if="progressForm.errors.decrease_reason" class="text-sm text-negative">
                                {{ progressForm.errors.decrease_reason }}
                            </p>
                        </div>

                        <!-- FileDropzone replacing native file input (§8.15) -->
                        <FileDropzone
                            id="project-progress-photos"
                            v-model="progressForm.photos"
                            :label="projectManage.progress.dropzoneLabel"
                            required
                            :max-files="5"
                            :max-size-mb="5"
                            :hint="projectManage.progress.dropzoneHint"
                            :server-error="progressForm.errors.photos ?? null"
                            :disabled="progressForm.processing"
                        />
                    </div>
                </div>

                <!-- Card footer: change status & disabled reason left, primary submit right (§8.13) -->
                <div
                    class="flex flex-col gap-3 border-t border-stroke pt-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="space-y-1 text-sm">
                        <p class="flex items-center gap-2 font-medium text-content-secondary">
                            <span
                                :class="[
                                    'h-2 w-2 shrink-0 rounded-full',
                                    hasUnsavedChanges ? 'bg-warning-solid' : 'bg-stroke-strong',
                                ]"
                                aria-hidden="true"
                            />
                            <span>
                                {{
                                    hasUnsavedChanges
                                        ? projectManage.progress.statusUnsaved
                                        : projectManage.progress.statusUnchanged
                                }}
                            </span>
                        </p>
                        <p v-if="disabledReason" class="text-sm text-content-secondary">
                            {{ disabledReason }}
                        </p>
                    </div>

                    <div class="flex shrink-0 justify-end">
                        <Button
                            type="submit"
                            variant="primary"
                            :loading="progressForm.processing"
                            :disabled="isSubmitDisabled"
                        >
                            {{
                                progressForm.processing
                                    ? projectManage.progress.submitting
                                    : projectManage.progress.submit
                            }}
                        </Button>
                    </div>
                </div>
            </form>
        </Card>

        <!-- PhotoGallery (§8.16) -->
        <PhotoGallery
            :photos="galleryPhotos"
            :title="projectManage.progress.galleryTitle"
            :empty-title="projectManage.progress.galleryEmptyTitle"
            :empty-description="projectManage.progress.galleryEmptyDescription"
            :empty-action-label="projectManage.progress.galleryEmptyAction"
            @empty-action="focusDropzone"
        />
    </div>
</template>
