<script setup lang="ts">
// ListCard: compact activity / request list card. docs/DESIGN.md §8.5.
// Shows up to 5 rows (h-16, divided by border-stroke); remainder via "Lihat semua" in CardHeader.
// Left: 36 px avatar/initials circle; middle: title + subtitle; right: status Badge + action menu button.

import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/dashboard/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';

export type ListBadgeColor = 'positive' | 'negative' | 'warning' | 'info' | 'demo' | 'neutral';

export interface ListCardItem {
    id: string | number;
    title: string;
    subtitle: string;
    initials?: string;
    href?: string;
    badgeLabel?: string;
    badgeColor?: ListBadgeColor;
}

interface Props {
    title: string;
    subtitle?: string;
    items: ListCardItem[];
    maxItems?: number;
    viewAllHref?: string;
    viewAllLabel?: string;
    showRowAction?: boolean;
    rowActionLabel?: string;
    emptyTitle?: string;
    emptyDescription?: string;
}

const props = withDefaults(defineProps<Props>(), {
    subtitle: undefined,
    maxItems: 5,
    viewAllHref: undefined,
    viewAllLabel: 'Lihat semua',
    showRowAction: false,
    rowActionLabel: 'Aksi lainnya',
    emptyTitle: 'Belum ada data',
    emptyDescription: 'Daftar akan muncul di sini setelah data tersedia.',
});

const emit = defineEmits<{
    rowAction: [item: ListCardItem];
}>();

const visibleItems = computed(() => props.items.slice(0, Math.max(1, props.maxItems)));

function initialsFor(item: ListCardItem): string {
    if (item.initials) {
        return item.initials.slice(0, 2).toUpperCase();
    }
    const parts = item.title.trim().split(/\s+/).filter(Boolean);
    const first = parts[0];
    const second = parts[1];
    if (first && second) {
        return `${first.charAt(0)}${second.charAt(0)}`.toUpperCase();
    }
    return item.title.slice(0, 2).toUpperCase() || '?';
}
</script>

<template>
    <Card padding="app" class="flex h-full flex-col">
        <CardHeader :title="title" :subtitle="subtitle" :view-all-href="viewAllHref" :view-all-label="viewAllLabel" />

        <EmptyState
            v-if="visibleItems.length === 0"
            :title="emptyTitle"
            :description="emptyDescription"
            illustration="plang-empty"
            compact
        >
            <slot name="emptyAction" />
        </EmptyState>

        <ul v-else class="divide-y divide-stroke">
            <li v-for="item in visibleItems" :key="item.id" class="flex h-16 items-center gap-3">
                <!-- 36 px avatar circle -->
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-stroke bg-surface-subtle text-sm font-medium text-content-secondary"
                    aria-hidden="true"
                >
                    {{ initialsFor(item) }}
                </span>

                <!-- Two-line text (truncated cleanly) -->
                <div class="min-w-0 flex-1">
                    <Link
                        v-if="item.href"
                        :href="item.href"
                        class="block truncate text-sm font-medium text-content transition-colors hover:text-primary"
                    >
                        {{ item.title }}
                    </Link>
                    <p v-else class="truncate text-sm font-medium text-content">
                        {{ item.title }}
                    </p>
                    <p class="truncate text-sm text-content-secondary">
                        {{ item.subtitle }}
                    </p>
                </div>

                <!-- Status badge + optional row action button -->
                <div class="flex shrink-0 items-center gap-2">
                    <Badge v-if="item.badgeLabel" :color="item.badgeColor ?? 'neutral'">
                        {{ item.badgeLabel }}
                    </Badge>

                    <button
                        v-if="showRowAction"
                        type="button"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-md text-content-secondary transition-colors hover:bg-surface-muted hover:text-content"
                        :aria-label="`${rowActionLabel}: ${item.title}`"
                        @click="emit('rowAction', item)"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <circle cx="10" cy="4" r="1.5" />
                            <circle cx="10" cy="10" r="1.5" />
                            <circle cx="10" cy="16" r="1.5" />
                        </svg>
                    </button>
                </div>
            </li>
        </ul>
    </Card>
</template>
