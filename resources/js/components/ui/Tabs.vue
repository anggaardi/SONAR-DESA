<script setup lang="ts">
// Tabs: underlined tab bar with count chips and keyboard arrow navigation.
// docs/DESIGN.md §8.12 & §12.
// - Base line border-b border-stroke; active tab text-primary with 2 px bottom primary border & rounded-t-md.
// - Count shown as a small chip behind the label (no parentheses).
// - Horizontal scroll on mobile (no-scrollbar) with active tab scrolled into view.
// - role="tablist", ArrowLeft / ArrowRight / Home / End keyboard navigation, aria-selected & aria-controls.

import { nextTick, ref, watch } from 'vue';
import { formatNumber } from '@/lib/format';

export interface TabItem {
    id: string;
    label: string;
    count?: number;
    controlsId?: string;
}

interface Props {
    items: TabItem[];
    modelValue: string;
    ariaLabel?: string;
}

const props = withDefaults(defineProps<Props>(), {
    ariaLabel: 'Navigasi tab',
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const tabRefs = ref<Array<HTMLButtonElement | null>>([]);

function selectTab(id: string): void {
    emit('update:modelValue', id);
}

function handleKeydown(event: KeyboardEvent, currentIndex: number): void {
    const total = props.items.length;
    if (total === 0) {
        return;
    }

    let nextIndex: number | null = null;
    if (event.key === 'ArrowRight') {
        nextIndex = (currentIndex + 1) % total;
    } else if (event.key === 'ArrowLeft') {
        nextIndex = (currentIndex - 1 + total) % total;
    } else if (event.key === 'Home') {
        nextIndex = 0;
    } else if (event.key === 'End') {
        nextIndex = total - 1;
    }

    if (nextIndex === null) {
        return;
    }

    event.preventDefault();
    const nextItem = props.items[nextIndex];
    if (nextItem) {
        emit('update:modelValue', nextItem.id);
        void nextTick(() => {
            tabRefs.value[nextIndex]?.focus();
        });
    }
}

watch(
    () => props.modelValue,
    async (activeId) => {
        await nextTick();
        const idx = props.items.findIndex((item) => item.id === activeId);
        if (idx >= 0) {
            tabRefs.value[idx]?.scrollIntoView({
                behavior: 'auto',
                inline: 'nearest',
                block: 'nearest',
            });
        }
    },
);
</script>

<template>
    <div class="border-b border-stroke">
        <div class="-mb-px no-scrollbar flex items-center gap-1 overflow-x-auto" role="tablist" :aria-label="ariaLabel">
            <button
                v-for="(item, index) in items"
                :id="`tab-${item.id}`"
                :key="item.id"
                :ref="(el) => (tabRefs[index] = el as HTMLButtonElement | null)"
                type="button"
                role="tab"
                :aria-selected="modelValue === item.id"
                :aria-controls="item.controlsId ?? `panel-${item.id}`"
                :tabindex="modelValue === item.id ? 0 : -1"
                :class="[
                    'inline-flex h-11 shrink-0 items-center gap-2 rounded-t-md border-b-2 px-3 text-sm font-medium whitespace-nowrap transition-colors duration-150',
                    modelValue === item.id
                        ? 'border-primary text-primary'
                        : 'border-transparent text-content-secondary hover:text-content',
                ]"
                @click="selectTab(item.id)"
                @keydown="handleKeydown($event, index)"
            >
                <span>{{ item.label }}</span>
                <span
                    v-if="item.count !== undefined"
                    :class="[
                        'rounded-full px-2 py-0.5 text-xs font-medium tabular-nums',
                        modelValue === item.id
                            ? 'bg-primary-subtle text-primary'
                            : 'bg-surface-muted text-content-secondary',
                    ]"
                >
                    {{ formatNumber(item.count) }}
                </span>
            </button>
        </div>
    </div>
</template>
