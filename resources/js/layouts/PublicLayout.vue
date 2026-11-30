<script setup lang="ts">
// PublicLayout: single-column layout for citizen-facing screens (warga).
// docs/DESIGN.md §2 & §4: bg-surface canvas, max-w-md (448 px), designed from 360 px, no horizontal scroll.
// DemoBanner comes from RootLayout (app.ts), so it is not repeated here.
</script>

<template>
    <div class="min-h-screen overflow-x-clip bg-surface text-content antialiased">
        <main class="mx-auto w-full max-w-md px-4 pt-6 pb-12">
            <slot />
        </main>
    </div>
</template>
