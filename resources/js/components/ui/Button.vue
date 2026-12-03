<script setup lang="ts">
// Button: base interactive control. docs/DESIGN.md §6.
// - primary: bg-primary text-content-inverse, hover primary-hover. ONE per screen (PRD 6.1).
// - secondary: border-stroke-strong bg-surface text-content.
// - ghost: text-primary only.
// - ghost-danger: text-negative without red box, for destructive actions in panels/headers (§8.9).
// - danger: bordered destructive button for confirmation dialogs.
// - md: h-11 (44 px) on touch screens, h-10 (40 px) from md breakpoint up.
// - sm: h-8 text-sm, for small buttons in table rows and card headers.
// - whitespace-nowrap on all buttons so labels never wrap (§8.9).
// Loading: label stays visible, spinner is added, button is disabled.
// If `href` is passed, renders as an Inertia <Link>.

import { Link } from '@inertiajs/vue3';

type Variant = 'primary' | 'secondary' | 'ghost' | 'ghost-danger' | 'danger';
type Size = 'md' | 'sm';

interface Props {
    href?: string;
    variant?: Variant;
    size?: Size;
    type?: 'button' | 'submit' | 'reset';
    disabled?: boolean;
    loading?: boolean;
}

withDefaults(defineProps<Props>(), {
    href: undefined,
    variant: 'secondary',
    size: 'md',
    type: 'button',
    disabled: false,
    loading: false,
});

const variantClasses: Record<Variant, string> = {
    primary: 'bg-primary text-content-inverse hover:bg-primary-hover',
    secondary: 'border border-stroke-strong bg-surface text-content hover:bg-surface-muted',
    ghost: 'text-primary hover:bg-primary-subtle',
    'ghost-danger': 'text-negative hover:bg-negative-subtle',
    danger: 'border border-negative-border bg-surface text-negative hover:bg-negative-subtle',
};

const sizeClasses: Record<Size, string> = {
    md: 'h-11 px-4 text-base md:h-10',
    sm: 'h-8 px-3 text-sm',
};
</script>

<template>
    <Link
        v-if="href"
        :href="href"
        :aria-disabled="disabled || loading ? 'true' : undefined"
        :class="[
            'inline-flex items-center justify-center gap-2 rounded-md font-medium whitespace-nowrap transition-colors',
            variantClasses[variant],
            sizeClasses[size],
            (disabled || loading) && 'pointer-events-none opacity-50',
        ]"
    >
        <slot />
    </Link>
    <button
        v-else
        :type="type"
        :disabled="disabled || loading"
        :class="[
            'inline-flex items-center justify-center gap-2 rounded-md font-medium whitespace-nowrap transition-colors duration-150',
            disabled && !loading
                ? 'cursor-not-allowed border border-stroke bg-surface-muted text-content-tertiary'
                : variantClasses[variant],
            sizeClasses[size],
            loading && 'cursor-not-allowed opacity-75',
        ]"
    >
        <!-- Loading spinner: label stays visible -->
        <svg v-if="loading" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
        </svg>

        <slot />
    </button>
</template>
