<script setup lang="ts">
// Dialog: native <dialog> opened with showModal() (focus is trapped, ::backdrop is the overlay).
// docs/DESIGN.md §6: rounded-lg shadow-sm, title at top, actions at the bottom. Overlay: bg-content/50.
// Close via the X button, Escape, or a click on the backdrop. `persistent` disables all three.

import { nextTick, onBeforeUnmount, ref, watch } from 'vue';

interface Props {
    open: boolean;
    title: string;
    // Prevents closing on backdrop click / Escape and hides the X button. Use for destructive confirmations.
    persistent?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    persistent: false,
});

const emit = defineEmits<{
    close: [];
}>();

const dialogEl = ref<HTMLDialogElement | null>(null);

function requestClose(): void {
    if (!props.persistent) {
        emit('close');
    }
}

// Backdrop clicks land on the <dialog> element itself; clicks inside the panel land on its children.
function onDialogClick(event: MouseEvent): void {
    if (event.target === dialogEl.value) {
        requestClose();
    }
}

function sync(isOpen: boolean): void {
    const el = dialogEl.value;
    if (!el) {
        return;
    }

    if (isOpen && !el.open) {
        el.showModal?.();
    } else if (!isOpen && el.open) {
        el.close?.();
    }
}

watch(
    () => props.open,
    (isOpen) => {
        void nextTick(() => sync(isOpen));
    },
    { immediate: true, flush: 'post' },
);

onBeforeUnmount(() => sync(false));
</script>

<template>
    <Teleport to="body">
        <dialog
            ref="dialogEl"
            :aria-label="title"
            class="fixed top-1/2 left-1/2 z-50 m-0 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 overflow-hidden rounded-lg bg-surface p-0 text-content shadow-sm backdrop:bg-content/50"
            @cancel.prevent="requestClose"
            @click="onDialogClick"
        >
            <div class="flex max-h-[88dvh] flex-col">
                <!-- Header -->
                <div class="flex shrink-0 items-start justify-between border-b border-stroke px-5 py-4 sm:px-6">
                    <h2 class="text-base font-semibold text-content">{{ title }}</h2>
                    <button
                        v-if="!persistent"
                        type="button"
                        class="ml-4 shrink-0 rounded-md p-1 text-content-secondary transition-colors hover:bg-surface-muted"
                        aria-label="Tutup"
                        @click="requestClose"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 20 20" stroke="currentColor" aria-hidden="true">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M5 5l10 10M15 5L5 15"
                            />
                        </svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-4 text-sm text-content sm:px-6">
                    <slot />
                </div>

                <!-- Actions -->
                <div
                    v-if="$slots.actions"
                    class="flex shrink-0 justify-end gap-3 border-t border-stroke bg-surface px-5 py-4 sm:px-6"
                >
                    <slot name="actions" />
                </div>
            </div>
        </dialog>
    </Teleport>
</template>
