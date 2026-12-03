<script setup lang="ts">
// FileDropzone: accessible drag-and-drop photo uploader replacing native browser file input.
// docs/DESIGN.md §8.15, §9.5, §12.
// - Dashed area clickable & keyboard focusable (<label> + sr-only input); zero English browser strings.
// - Dragover highlights with border-primary bg-primary-subtle (150 ms transition).
// - Mobile offers "Ambil foto" (camera capture) and "Pilih dari galeri".
// - Preview grid (3 cols mobile, 5 cols sm+) with aspect-square thumbnails, remove button, filename, and "x dari 5 foto".
// - Friendly inline Alert validation for size (> 5 MB), count (> maxFiles), and format.

import { onBeforeUnmount, ref, watch } from 'vue';
import Alert from '@/components/ui/Alert.vue';
import { formatNumber } from '@/lib/format';

interface Props {
    modelValue: File[];
    id?: string;
    label: string;
    required?: boolean;
    accept?: string;
    maxFiles?: number;
    maxSizeMb?: number;
    hint?: string;
    serverError?: string | null;
    disabled?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    id: 'file-dropzone',
    required: false,
    accept: 'image/jpeg,image/png,image/webp',
    maxFiles: 5,
    maxSizeMb: 5,
    hint: 'JPG atau PNG, maksimal 5 MB per foto. 1 sampai 5 foto.',
    serverError: null,
    disabled: false,
});

const emit = defineEmits<{
    'update:modelValue': [files: File[]];
}>();

const isDragging = ref(false);
const localError = ref<string | null>(null);
const fileInputRef = ref<HTMLInputElement | null>(null);
const cameraInputRef = ref<HTMLInputElement | null>(null);

interface PreviewItem {
    key: string;
    file: File;
    url: string;
}

const previews = ref<PreviewItem[]>([]);

function rebuildPreviews(files: File[]): void {
    const oldUrls = new Map(previews.value.map((p) => [p.file, p.url]));
    const next: PreviewItem[] = [];

    for (const [idx, file] of files.entries()) {
        const existingUrl = oldUrls.get(file);
        if (existingUrl) {
            oldUrls.delete(file);
            next.push({ key: `${file.name}-${file.size}-${idx}`, file, url: existingUrl });
        } else {
            next.push({ key: `${file.name}-${file.size}-${idx}`, file, url: URL.createObjectURL(file) });
        }
    }

    for (const staleUrl of oldUrls.values()) {
        URL.revokeObjectURL(staleUrl);
    }

    previews.value = next;
}

watch(
    () => props.modelValue,
    (files) => {
        rebuildPreviews(files);
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    for (const item of previews.value) {
        URL.revokeObjectURL(item.url);
    }
});

const allowedTypes = new Set(['image/jpeg', 'image/png', 'image/webp']);

function addFiles(incoming: FileList | File[]): void {
    if (props.disabled) {
        return;
    }

    localError.value = null;
    const maxBytes = props.maxSizeMb * 1024 * 1024;
    const accepted: File[] = [...props.modelValue];

    for (const file of Array.from(incoming)) {
        if (file.type && !allowedTypes.has(file.type)) {
            localError.value = 'Format foto harus JPG, PNG, atau WebP.';
            continue;
        }
        if (file.size > maxBytes) {
            localError.value = `Foto lebih dari ${formatNumber(props.maxSizeMb)} MB. Pilih foto yang lebih kecil.`;
            continue;
        }
        if (accepted.length >= props.maxFiles) {
            localError.value = `Maksimal ${formatNumber(props.maxFiles)} foto yang bisa dipilih.`;
            break;
        }
        accepted.push(file);
    }

    emit('update:modelValue', accepted);
}

function handleInputChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files.length > 0) {
        addFiles(target.files);
    }
    target.value = '';
}

function handleDragOver(event: DragEvent): void {
    if (props.disabled) {
        return;
    }
    event.preventDefault();
    isDragging.value = true;
}

function handleDragLeave(): void {
    isDragging.value = false;
}

function handleDrop(event: DragEvent): void {
    event.preventDefault();
    isDragging.value = false;
    if (props.disabled) {
        return;
    }
    if (event.dataTransfer?.files && event.dataTransfer.files.length > 0) {
        addFiles(event.dataTransfer.files);
    }
}

function removeAt(index: number): void {
    localError.value = null;
    const next = props.modelValue.filter((_, idx) => idx !== index);
    emit('update:modelValue', next);
}

function triggerFilePicker(): void {
    if (!props.disabled) {
        fileInputRef.value?.click();
    }
}

function triggerCameraPicker(): void {
    if (!props.disabled) {
        cameraInputRef.value?.click();
    }
}
</script>

<template>
    <div class="space-y-3">
        <!-- Label with "(wajib)" instead of asterisk (§8.15 & §9.5) -->
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <label :for="id" class="text-sm font-medium text-content">
                {{ label }}
                <span v-if="required" class="font-normal text-content-secondary">(wajib)</span>
            </label>
            <span class="text-sm text-content-secondary tabular-nums">
                {{
                    modelValue.length > 0
                        ? `${formatNumber(modelValue.length)} dari ${formatNumber(maxFiles)} foto`
                        : 'Belum ada foto dipilih'
                }}
            </span>
        </div>

        <!-- Hidden accessible inputs -->
        <input
            :id="id"
            ref="fileInputRef"
            type="file"
            :accept="accept"
            multiple
            :disabled="disabled"
            class="sr-only"
            @change="handleInputChange"
        />
        <input
            ref="cameraInputRef"
            type="file"
            accept="image/*"
            capture="environment"
            :disabled="disabled"
            class="sr-only"
            @change="handleInputChange"
        />

        <!-- Dashed Drop Area -->
        <label
            :for="id"
            :class="[
                'flex cursor-pointer flex-col items-center justify-center gap-3 rounded-lg border border-dashed p-6 text-center transition-colors duration-150',
                isDragging
                    ? 'border-primary bg-primary-subtle'
                    : 'border-stroke-strong bg-surface-subtle hover:bg-surface-muted/60',
                disabled && 'cursor-not-allowed opacity-60',
            ]"
            @dragover="handleDragOver"
            @dragleave="handleDragLeave"
            @drop="handleDrop"
        >
            <span
                class="flex h-10 w-10 items-center justify-center rounded-full border border-stroke bg-surface text-content-secondary"
                aria-hidden="true"
            >
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"
                    />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </span>

            <!-- Desktop prompt -->
            <div class="hidden flex-wrap items-center justify-center gap-2 text-sm text-content sm:flex">
                <span>Seret foto ke sini atau</span>
                <button
                    type="button"
                    :disabled="disabled || modelValue.length >= maxFiles"
                    class="inline-flex h-9 items-center justify-center rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted disabled:cursor-not-allowed disabled:border-stroke disabled:bg-surface-muted disabled:text-content-tertiary"
                    @click.prevent="triggerFilePicker"
                >
                    Pilih foto
                </button>
            </div>

            <!-- Mobile prompt: Ambil foto + Pilih dari galeri -->
            <div class="flex flex-wrap items-center justify-center gap-2 sm:hidden">
                <button
                    type="button"
                    :disabled="disabled || modelValue.length >= maxFiles"
                    class="inline-flex h-11 items-center justify-center rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted disabled:cursor-not-allowed disabled:border-stroke disabled:bg-surface-muted disabled:text-content-tertiary"
                    @click.prevent="triggerCameraPicker"
                >
                    Ambil foto
                </button>
                <button
                    type="button"
                    :disabled="disabled || modelValue.length >= maxFiles"
                    class="inline-flex h-11 items-center justify-center rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium whitespace-nowrap text-content transition-colors duration-150 hover:bg-surface-muted disabled:cursor-not-allowed disabled:border-stroke disabled:bg-surface-muted disabled:text-content-tertiary"
                    @click.prevent="triggerFilePicker"
                >
                    Pilih dari galeri
                </button>
            </div>

            <p class="text-sm text-content-secondary">
                {{ hint }}
            </p>
        </label>

        <!-- Friendly inline validation alerts -->
        <Alert v-if="localError" color="negative">
            {{ localError }}
        </Alert>
        <Alert v-else-if="serverError" color="negative">
            {{ serverError }}
        </Alert>

        <!-- Preview Grid (3 cols mobile, 5 cols sm+) -->
        <div v-if="previews.length > 0" class="grid grid-cols-3 gap-3 sm:grid-cols-5">
            <div v-for="(item, index) in previews" :key="item.key" class="group relative flex flex-col gap-1.5">
                <div class="relative aspect-square overflow-hidden rounded-md border border-stroke bg-surface-muted">
                    <img :src="item.url" :alt="`Pratinjau ${item.file.name}`" class="h-full w-full object-cover" />
                    <button
                        type="button"
                        aria-label="Hapus foto"
                        class="absolute top-1 right-1 inline-flex h-7 w-7 items-center justify-center rounded-full border border-stroke bg-surface text-content transition-colors duration-150 hover:bg-negative-subtle hover:text-negative"
                        @click="removeAt(index)"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <p class="truncate text-sm text-content-secondary" :title="item.file.name">
                    {{ item.file.name }}
                </p>
            </div>
        </div>
    </div>
</template>
