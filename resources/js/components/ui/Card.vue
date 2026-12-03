<script setup lang="ts">
// Card: docs/DESIGN.md §6. rounded-lg border border-stroke bg-surface, no shadow, no card inside card.
// padding "base" = p-4 (citizen screens); "app" = p-4 on phones, p-6 from md up (desa/BPD dashboards).
// surface "subtle" is for secondary blocks inside a page, not for nesting a card in a card.

interface Props {
    padding?: 'base' | 'app';
    surface?: 'default' | 'subtle';
}

withDefaults(defineProps<Props>(), {
    padding: 'base',
    surface: 'default',
});
</script>

<template>
    <div
        :class="[
            'rounded-lg border border-stroke',
            padding === 'app' ? 'p-4 md:p-6' : 'p-4',
            surface === 'subtle' ? 'bg-surface-subtle' : 'bg-surface',
        ]"
    >
        <slot />
    </div>
</template>
