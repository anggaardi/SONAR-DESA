<script setup lang="ts">
// PhotoGallery: responsive 2/3/4 column photo gallery with aspect-[4/3] cards,
// skeleton placeholder, lazy loading, three-dot action menu, keyboard lightbox Dialog, and EmptyState.
// docs/DESIGN.md §8.16 & §12.

import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import { formatDateTime, formatNumber } from '@/lib/format';

export interface GalleryPhoto {
    id: number | string;
    url: string;
    created_at: string;
    alt?: string;
}

interface Props {
    photos: GalleryPhoto[];
    title?: string;
    canDelete?: boolean;
    emptyTitle?: string;
    emptyDescription?: string;
    emptyActionLabel?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Galeri foto dokumentasi',
    canDelete: false,
    emptyTitle: 'Belum ada foto',
    emptyDescription: 'Foto lapangan akan tampil di sini setelah diunggah.',
    emptyActionLabel: 'Unggah foto',
});

const emit = defineEmits<{
    emptyAction: [];
    delete: [photo: GalleryPhoto];
}>();

const loadedIds = ref<Set<number | string>>(new Set());
const openMenuId = ref<number | string | null>(null);
const lightboxIndex = ref<number | null>(null);
const triggerButtonRefs = ref<Record<string, HTMLButtonElement | null>>({});
const lastTriggerId = ref<string | null>(null);

const activePhoto = computed<GalleryPhoto | null>(() =>
    lightboxIndex.value !== null ? (props.photos[lightboxIndex.value] ?? null) : null,
);

function markLoaded(id: number | string): void {
    loadedIds.value.add(id);
}

function openLightbox(index: number, triggerId: string): void {
    openMenuId.value = null;
    lastTriggerId.value = triggerId;
    lightboxIndex.value = index;
}

function closeLightbox(): void {
    lightboxIndex.value = null;
    const idToFocus = lastTriggerId.value;
    if (idToFocus) {
        void nextTick(() => {
            triggerButtonRefs.value[idToFocus]?.focus();
        });
    }
}

function prevPhoto(): void {
    if (lightboxIndex.value === null || props.photos.length <= 1) {
        return;
    }
    lightboxIndex.value = (lightboxIndex.value - 1 + props.photos.length) % props.photos.length;
}

function nextPhoto(): void {
    if (lightboxIndex.value === null || props.photos.length <= 1) {
        return;
    }
    lightboxIndex.value = (lightboxIndex.value + 1) % props.photos.length;
}

function toggleMenu(id: number | string): void {
    openMenuId.value = openMenuId.value === id ? null : id;
}

function handleDocumentClick(event: MouseEvent): void {
    const target = event.target as HTMLElement | null;
    if (!target?.closest('[data-photo-menu]')) {
        openMenuId.value = null;
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (lightboxIndex.value === null) {
        return;
    }
    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        prevPhoto();
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        nextPhoto();
    }
}

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <section class="space-y-4" aria-label="Galeri foto dokumentasi">
        <!-- Section heading + count chip -->
        <div class="flex items-center gap-2">
            <h3 class="text-base font-semibold text-content">{{ title }}</h3>
            <span
                class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-medium text-content-secondary tabular-nums"
            >
                {{ formatNumber(photos.length) }}
            </span>
        </div>

        <!-- EmptyState when no photos -->
        <Card v-if="photos.length === 0" padding="app">
            <EmptyState :title="emptyTitle" :description="emptyDescription" illustration="plang-empty" compact>
                <Button type="button" variant="secondary" size="sm" @click="emit('emptyAction')">
                    {{ emptyActionLabel }}
                </Button>
            </EmptyState>
        </Card>

        <!-- 2 / 3 / 4 column grid -->
        <div v-else class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
            <article
                v-for="(photo, index) in photos"
                :key="photo.id"
                class="flex flex-col overflow-hidden rounded-lg border border-stroke bg-surface"
            >
                <button
                    :ref="(el) => (triggerButtonRefs[String(photo.id)] = el as HTMLButtonElement | null)"
                    type="button"
                    class="group relative aspect-[4/3] w-full overflow-hidden bg-surface-muted text-left"
                    :aria-label="`Lihat besar ${photo.alt ?? `Foto dokumentasi ${index + 1}`}`"
                    @click="openLightbox(index, String(photo.id))"
                >
                    <div v-if="!loadedIds.has(photo.id)" class="absolute inset-0 bg-surface-muted" aria-hidden="true" />
                    <img
                        :src="photo.url"
                        :alt="
                            photo.alt ?? `Foto dokumentasi lapangan ${index + 1} (${formatDateTime(photo.created_at)})`
                        "
                        loading="lazy"
                        class="h-full w-full object-cover"
                        @load="markLoaded(photo.id)"
                    />
                    <span
                        class="pointer-events-none absolute inset-0 flex items-center justify-center bg-content/0 transition-colors duration-150 group-hover:bg-content/30 group-focus-visible:bg-content/30"
                        aria-hidden="true"
                    >
                        <span
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-surface text-content opacity-0 transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16zm0-11v6m-3-3h6"
                                />
                            </svg>
                        </span>
                    </span>
                </button>

                <div class="relative flex items-center justify-between gap-2 border-t border-stroke px-3 py-2.5">
                    <span class="truncate text-sm text-content-secondary tabular-nums">
                        {{ formatDateTime(photo.created_at) }}
                    </span>

                    <div class="relative shrink-0" data-photo-menu>
                        <button
                            type="button"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-content-secondary transition-colors duration-150 hover:bg-surface-muted hover:text-content"
                            :aria-label="`Menu foto ${index + 1}`"
                            :aria-expanded="openMenuId === photo.id"
                            @click.stop="toggleMenu(photo.id)"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <circle cx="10" cy="4" r="1.5" />
                                <circle cx="10" cy="10" r="1.5" />
                                <circle cx="10" cy="16" r="1.5" />
                            </svg>
                        </button>

                        <div
                            v-if="openMenuId === photo.id"
                            class="absolute right-0 bottom-9 z-20 min-w-36 rounded-lg border border-stroke bg-surface py-1 shadow-sm"
                            role="menu"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-content transition-colors duration-150 hover:bg-surface-muted"
                                @click="openLightbox(index, String(photo.id))"
                            >
                                Lihat besar
                            </button>
                            <button
                                v-if="canDelete"
                                type="button"
                                role="menuitem"
                                class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-negative transition-colors duration-150 hover:bg-negative-subtle"
                                @click="
                                    openMenuId = null;
                                    emit('delete', photo);
                                "
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <!-- Lightbox Dialog (bg-black allowed for photo lightbox per DESIGN.md §8.16 & §13) -->
        <Dialog
            :open="activePhoto !== null"
            :title="
                activePhoto ? `Foto dokumentasi ${(lightboxIndex ?? 0) + 1} dari ${formatNumber(photos.length)}` : ''
            "
            @close="closeLightbox"
        >
            <div v-if="activePhoto" class="space-y-3">
                <div class="flex items-center justify-center overflow-hidden rounded-lg bg-black p-2">
                    <img
                        :src="activePhoto.url"
                        :alt="
                            activePhoto.alt ??
                            `Foto dokumentasi lapangan ${(lightboxIndex ?? 0) + 1} (${formatDateTime(activePhoto.created_at)})`
                        "
                        class="max-h-[62vh] w-auto max-w-full object-contain"
                    />
                </div>
                <p class="text-sm text-content-secondary tabular-nums">
                    Diunggah {{ formatDateTime(activePhoto.created_at) }}
                </p>
            </div>

            <template #actions>
                <div class="flex w-full items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <Button v-if="photos.length > 1" type="button" variant="secondary" size="sm" @click="prevPhoto">
                            Sebelumnya
                        </Button>
                        <Button v-if="photos.length > 1" type="button" variant="secondary" size="sm" @click="nextPhoto">
                            Berikutnya
                        </Button>
                    </div>
                    <Button type="button" variant="secondary" size="sm" @click="closeLightbox"> Tutup </Button>
                </div>
            </template>
        </Dialog>
    </section>
</template>
