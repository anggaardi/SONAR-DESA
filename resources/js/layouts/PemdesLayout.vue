<script setup lang="ts">
// Shared Pemdes layout wrapper delegating grouped sidebar, topbar, and profile card to AppLayout.
// docs/DESIGN.md §7 & §10.

import AppLayout from '@/layouts/AppLayout.vue';

interface Props {
    village: {
        name: string;
        slug?: string;
        regency: string;
    };
    activeNav?: 'dashboard' | 'audits' | 'projects';
    showTopbar?: boolean;
}

withDefaults(defineProps<Props>(), {
    activeNav: 'dashboard',
    showTopbar: true,
});
</script>

<template>
    <AppLayout
        :active-nav="activeNav"
        :village-name="village.name"
        :village-slug="village.slug"
        :regency="village.regency"
        :show-topbar="showTopbar"
    >
        <template v-if="$slots.breadcrumb" #breadcrumb>
            <slot name="breadcrumb" />
        </template>

        <template v-if="$slots.headerActions" #topbarAction>
            <slot name="headerActions" />
        </template>

        <slot />
    </AppLayout>
</template>
