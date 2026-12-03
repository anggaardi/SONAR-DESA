<script setup lang="ts">
// PageHeader: required header at the top of every app page. docs/DESIGN.md §7.3 & §9.1.
// Order: breadcrumb (when depth > 1), H1 (text-2xl md:text-3xl font-semibold),
// one-sentence purpose description (text-base text-content-secondary), and right-aligned actions
// (at most one primary button per screen). Bottom margin: mb-6.

import { Link } from '@inertiajs/vue3';
import { appNav } from '@/lib/labels';

export interface BreadcrumbItem {
    label: string;
    href?: string;
}

interface Props {
    title: string;
    description: string;
    breadcrumbs?: BreadcrumbItem[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div class="min-w-0 flex-1">
            <!-- Breadcrumb (shown when depth > 1 or custom slot provided) -->
            <nav
                v-if="$slots.breadcrumb || breadcrumbs.length > 1"
                :aria-label="appNav.breadcrumbAriaLabel"
                class="mb-2"
            >
                <slot name="breadcrumb">
                    <ol class="flex flex-wrap items-center gap-1.5 text-sm text-content-secondary">
                        <li
                            v-for="(crumb, index) in breadcrumbs"
                            :key="`${crumb.label}-${index}`"
                            class="inline-flex items-center gap-1.5"
                        >
                            <Link
                                v-if="crumb.href && index < breadcrumbs.length - 1"
                                :href="crumb.href"
                                class="transition-colors hover:text-primary"
                            >
                                {{ crumb.label }}
                            </Link>
                            <span
                                v-else
                                :aria-current="index === breadcrumbs.length - 1 ? 'page' : undefined"
                                :class="index === breadcrumbs.length - 1 ? 'font-medium text-content' : ''"
                            >
                                {{ crumb.label }}
                            </span>
                            <svg
                                v-if="index < breadcrumbs.length - 1"
                                class="h-4 w-4 shrink-0 text-content-tertiary"
                                viewBox="0 0 20 20"
                                fill="none"
                                stroke="currentColor"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M7.5 5l5 5-5 5"
                                />
                            </svg>
                        </li>
                    </ol>
                </slot>
            </nav>

            <!-- H1 -->
            <h1 class="text-2xl font-semibold text-content md:text-3xl">
                {{ title }}
            </h1>

            <!-- One-sentence function description -->
            <p class="mt-1 max-w-3xl text-base text-content-secondary">
                {{ description }}
            </p>
        </div>

        <!-- Page actions (at most one primary, rest secondary) -->
        <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-3 md:pt-1">
            <slot name="actions" />
        </div>
    </div>
</template>
