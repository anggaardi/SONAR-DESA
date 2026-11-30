<script setup lang="ts">
// TableCard: compact summary table inside a standard Card. docs/DESIGN.md §8.6.
// Combines Card (h-full) + CardHeader + Table (4-6 columns, 5-8 rows recommended, "Lihat semua" in header).

import Card from '@/components/ui/Card.vue';
import CardHeader, { type CardSegment } from '@/components/ui/dashboard/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Table from '@/components/ui/Table.vue';

export interface TableCardColumn {
    key: string;
    label: string;
    align?: 'left' | 'right';
}

interface Props {
    title: string;
    subtitle?: string;
    columns: TableCardColumn[];
    caption: string;
    isEmpty?: boolean;
    stackOnMobile?: boolean;
    segments?: CardSegment[];
    activeSegment?: string;
    viewAllHref?: string;
    viewAllLabel?: string;
    showActionMenu?: boolean;
    emptyTitle?: string;
    emptyDescription?: string;
}

withDefaults(defineProps<Props>(), {
    subtitle: undefined,
    isEmpty: false,
    stackOnMobile: true,
    segments: () => [],
    activeSegment: undefined,
    viewAllHref: undefined,
    viewAllLabel: 'Lihat semua',
    showActionMenu: false,
    emptyTitle: 'Belum ada data',
    emptyDescription: 'Data tabel akan tampil di sini setelah tersedia.',
});

const emit = defineEmits<{
    'update:activeSegment': [value: string];
    actionClick: [];
}>();
</script>

<template>
    <Card padding="app" class="flex h-full flex-col">
        <CardHeader
            :title="title"
            :subtitle="subtitle"
            :segments="segments"
            :active-segment="activeSegment"
            :view-all-href="viewAllHref"
            :view-all-label="viewAllLabel"
            :show-action-menu="showActionMenu"
            @update:active-segment="emit('update:activeSegment', $event)"
            @action-click="emit('actionClick')"
        >
            <template v-if="$slots.controls" #controls>
                <slot name="controls" />
            </template>
        </CardHeader>

        <EmptyState
            v-if="isEmpty"
            :title="emptyTitle"
            :description="emptyDescription"
            illustration="plang-empty"
            compact
        >
            <slot name="emptyAction" />
        </EmptyState>

        <div v-else class="flex-1">
            <Table :columns="columns" :caption="caption" :stack-on-mobile="stackOnMobile">
                <slot />
                <template v-if="$slots.foot" #foot>
                    <slot name="foot" />
                </template>
            </Table>
        </div>
    </Card>
</template>
