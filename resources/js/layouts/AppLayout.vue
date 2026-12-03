<script setup lang="ts">
// AppLayout: unified application frame for Desa and BPD screens. docs/DESIGN.md §1.1, §7, §9.1, §10, §12.
// - Page canvas: bg-surface-subtle; sidebar & topbar: bg-surface + border-stroke, no shadow.
// - Sidebar: 256 px (w-64), collapsible to icon-only mode (w-20) on desktop, slide-over drawer on mobile.
//   Grouped navigation items (h-11 rounded-md text-base, active bg-primary-subtle text-primary) + profile card at bottom.
// - Topbar: h-16, search input, period selector, Filter button, notification bell, and one primary action slot.
// - Optional PageHeader props (title + description + breadcrumbs) or pages may mount <PageHeader> directly.

import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import PageHeader, { type BreadcrumbItem } from '@/components/ui/dashboard/PageHeader.vue';
import { appNav } from '@/lib/labels';
import type { Role } from '@/types/inertia';

export type NavIconName = 'home' | 'projects' | 'upload' | 'review' | 'reports' | 'public';

export interface NavItem {
    key: string;
    label: string;
    href: string;
    icon: NavIconName;
    active?: boolean;
}

export interface NavGroup {
    label: string;
    items: NavItem[];
}

interface Props {
    activeNav?: string;
    menuGroups?: NavGroup[];
    villageName?: string;
    villageSlug?: string;
    regency?: string;
    search?: string;
    period?: string;
    unreadNotifications?: number;
    showTopbar?: boolean;
    showSearch?: boolean;
    showPeriod?: boolean;
    showFilter?: boolean;
    showNotifications?: boolean;
    pageTitle?: string;
    pageDescription?: string;
    breadcrumbs?: BreadcrumbItem[];
}

const props = withDefaults(defineProps<Props>(), {
    activeNav: undefined,
    menuGroups: undefined,
    villageName: '',
    villageSlug: '',
    regency: '',
    search: '',
    period: '2026',
    unreadNotifications: 0,
    showTopbar: true,
    showSearch: true,
    showPeriod: true,
    showFilter: true,
    showNotifications: true,
    pageTitle: undefined,
    pageDescription: undefined,
    breadcrumbs: () => [],
});

const emit = defineEmits<{
    'update:search': [value: string];
    'update:period': [value: string];
    filter: [];
    notifications: [];
}>();

const page = usePage();
const hasDemoBanner = computed(() => Boolean(page.props.demo));
const mobileDrawerOpen = ref(false);
const sidebarCollapsed = ref(false);
const profileMenuOpen = ref(false);

const activeRole = computed<Role>(() => (page.props.auth?.user?.role ?? page.props.demo?.role ?? 'desa') as Role);
const isBpd = computed(() => activeRole.value === 'bpd');
const isPemda = computed(() => activeRole.value === 'pemda');
const homeHref = computed(() => (isPemda.value ? '/pemda' : isBpd.value ? '/bpd' : '/desa'));
const roleLabel = computed(() => appNav.sidebar.roleLabels[activeRole.value]);

const userName = computed(() => {
    if (page.props.auth?.user?.name) {
        return page.props.auth.user.name;
    }
    return props.villageName || roleLabel.value;
});

const userSubtitle = computed(() => {
    if (props.villageName && props.regency) {
        return `${props.villageName} · Kab. ${props.regency}`;
    }
    if (props.villageName) {
        return props.villageName;
    }
    if (props.regency) {
        return `Kab. ${props.regency}`;
    }
    return roleLabel.value;
});

const userInitials = computed(() => {
    const parts = userName.value.trim().split(/\s+/).filter(Boolean);
    const first = parts[0];
    const second = parts[1];
    if (first && second) {
        return `${first.charAt(0)}${second.charAt(0)}`.toUpperCase();
    }
    return userName.value.slice(0, 2).toUpperCase() || 'SD';
});

const publicVillageHref = computed(() => {
    const slug = props.villageSlug || page.props.demo?.village_slug;
    return slug ? `/d/${slug}` : '/';
});

const currentUrl = computed(() => page.url.split('?')[0] ?? '/');

function isItemActive(item: NavItem): boolean {
    if (typeof item.active === 'boolean') {
        return item.active;
    }
    if (props.activeNav) {
        return props.activeNav === item.key;
    }
    const target = item.href.split('#')[0] ?? '';
    if (target === '/desa' || target === '/bpd' || target === '/pemda') {
        return currentUrl.value === target;
    }
    return currentUrl.value === target || currentUrl.value.startsWith(`${target}/`);
}

const resolvedMenuGroups = computed<NavGroup[]>(() => {
    if (props.menuGroups) {
        return props.menuGroups;
    }

    if (isPemda.value) {
        return [
            {
                label: appNav.groups.work,
                items: [
                    { key: 'pemda-recap', label: appNav.items.pemdaRecap, href: '/pemda', icon: 'home' },
                    {
                        key: 'pemda-standards',
                        label: appNav.items.pemdaStandards,
                        href: '/pemda/acuan',
                        icon: 'projects',
                    },
                    { key: 'pemda-queue', label: appNav.items.pemdaQueue, href: '/pemda/tanpa-acuan', icon: 'review' },
                ],
            },
        ];
    }

    if (isBpd.value) {
        return [
            {
                label: appNav.groups.work,
                items: [
                    { key: 'bpd-review', label: appNav.items.bpdReview, href: '/bpd', icon: 'review' },
                    { key: 'bpd-reports', label: appNav.items.citizenReports, href: '/bpd/reports', icon: 'reports' },
                ],
            },
            {
                label: appNav.groups.reporting,
                items: [
                    { key: 'public', label: appNav.items.publicPage, href: publicVillageHref.value, icon: 'public' },
                ],
            },
        ];
    }

    return [
        {
            label: appNav.groups.work,
            items: [
                { key: 'dashboard', label: appNav.items.summary, href: '/desa', icon: 'home' },
                { key: 'projects', label: appNav.items.projects, href: '/desa/projects', icon: 'projects' },
                { key: 'audits', label: appNav.items.uploadRab, href: '/audits/create', icon: 'upload' },
            ],
        },
        {
            label: appNav.groups.reporting,
            items: [{ key: 'public', label: appNav.items.publicPage, href: publicVillageHref.value, icon: 'public' }],
        },
    ];
});

const notificationsAriaLabel = computed(() =>
    props.unreadNotifications > 0
        ? appNav.topbar.notificationsUnread(props.unreadNotifications)
        : appNav.topbar.notifications,
);

function toggleMobileDrawer(): void {
    mobileDrawerOpen.value = !mobileDrawerOpen.value;
}

function closeMobileDrawer(): void {
    mobileDrawerOpen.value = false;
}

function toggleSidebarCollapse(): void {
    sidebarCollapsed.value = !sidebarCollapsed.value;
}

function onSearchInput(event: Event): void {
    emit('update:search', (event.target as HTMLInputElement).value);
}

function onPeriodChange(event: Event): void {
    emit('update:period', (event.target as HTMLSelectElement).value);
}

function handleLogout(): void {
    profileMenuOpen.value = false;
    router.post('/logout');
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        mobileDrawerOpen.value = false;
        profileMenuOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div
        :class="[
            'min-h-screen overflow-x-clip bg-surface-subtle text-content antialiased md:overflow-hidden',
            hasDemoBanner ? 'md:h-[calc(100dvh-2.75rem)] md:min-h-0' : 'md:h-dvh md:min-h-0',
        ]"
    >
        <div class="flex min-h-screen md:h-full md:min-h-0">
            <!-- Sidebar (Drawer on mobile, fixed full-height pane on desktop) -->
            <nav
                id="app-sidebar"
                :aria-label="appNav.sidebar.navAriaLabel"
                :class="[
                    'fixed inset-y-0 left-0 z-30 flex flex-col border-r border-stroke bg-surface transition-transform duration-200 md:static md:h-full md:shrink-0 md:translate-x-0 md:transition-none',
                    sidebarCollapsed ? 'w-64 md:w-20' : 'w-64',
                    mobileDrawerOpen ? 'translate-x-0' : '-translate-x-full',
                ]"
            >
                <!-- Sidebar Header: Logo + Collapse / Close button -->
                <div
                    :class="[
                        'flex h-16 shrink-0 items-center border-b border-stroke px-4',
                        sidebarCollapsed ? 'justify-between md:justify-center md:px-2' : 'justify-between',
                    ]"
                >
                    <slot name="logo">
                        <Link
                            :href="homeHref"
                            :title="sidebarCollapsed ? appNav.appName : undefined"
                            class="flex min-w-0 items-center gap-3 text-content transition-colors hover:text-primary"
                            @click="closeMobileDrawer"
                        >
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-primary text-content-inverse"
                                aria-hidden="true"
                            >
                                <svg
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 21a9 9 0 100-18 9 9 0 000 18z"
                                    />
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 15a3 3 0 100-6 3 3 0 000 6z"
                                    />
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 3v3m0 12v3m9-9h-3M6 12H3"
                                    />
                                </svg>
                            </span>
                            <span :class="['min-w-0 truncate', sidebarCollapsed && 'md:hidden']">
                                <span class="block truncate text-base leading-tight font-semibold text-content">
                                    {{ appNav.appName }}
                                </span>
                                <span class="block truncate text-sm text-content-secondary">
                                    {{ roleLabel }}
                                </span>
                            </span>
                        </Link>
                    </slot>

                    <!-- Desktop collapse button -->
                    <button
                        type="button"
                        :aria-label="sidebarCollapsed ? appNav.sidebar.expand : appNav.sidebar.collapse"
                        :title="sidebarCollapsed ? appNav.sidebar.expand : appNav.sidebar.collapse"
                        :class="[
                            'hidden h-8 w-8 shrink-0 items-center justify-center rounded-md text-content-secondary transition-colors hover:bg-surface-muted hover:text-content md:inline-flex',
                            sidebarCollapsed && 'md:hidden',
                        ]"
                        @click="toggleSidebarCollapse"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.5"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    <!-- Mobile close drawer button (44x44 touch target) -->
                    <button
                        type="button"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md text-content-secondary transition-colors hover:bg-surface-muted hover:text-content md:hidden"
                        :aria-label="appNav.sidebar.closeMenu"
                        @click="closeMobileDrawer"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.5"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Expand button when desktop sidebar is collapsed -->
                <div v-if="sidebarCollapsed" class="hidden justify-center border-b border-stroke py-2 md:flex">
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-md text-content-secondary transition-colors hover:bg-surface-muted hover:text-content"
                        :aria-label="appNav.sidebar.expand"
                        :title="appNav.sidebar.expand"
                        @click="toggleSidebarCollapse"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.5"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <!-- Navigation Groups -->
                <div class="flex flex-1 flex-col gap-6 overflow-y-auto px-3 py-4">
                    <slot name="nav">
                        <div v-for="group in resolvedMenuGroups" :key="group.label" class="flex flex-col gap-1">
                            <p
                                :class="[
                                    'px-3 pb-1 text-sm font-medium text-content-tertiary',
                                    sidebarCollapsed && 'md:sr-only',
                                ]"
                            >
                                {{ group.label }}
                            </p>

                            <Link
                                v-for="item in group.items"
                                :key="item.key"
                                :href="item.href"
                                :title="sidebarCollapsed ? item.label : undefined"
                                :aria-current="isItemActive(item) ? 'page' : undefined"
                                :class="[
                                    'group relative flex h-11 items-center gap-3 rounded-md px-3 text-base transition-colors',
                                    sidebarCollapsed && 'md:justify-center md:px-0',
                                    isItemActive(item)
                                        ? 'bg-primary-subtle font-medium text-primary'
                                        : 'text-content-secondary hover:bg-surface-muted hover:text-content',
                                ]"
                                @click="closeMobileDrawer"
                            >
                                <!-- Home / Ringkasan -->
                                <svg
                                    v-if="item.icon === 'home'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"
                                    />
                                </svg>
                                <!-- Projects / Proyek -->
                                <svg
                                    v-else-if="item.icon === 'projects'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                                    />
                                </svg>
                                <!-- Upload RAB -->
                                <svg
                                    v-else-if="item.icon === 'upload'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                    />
                                </svg>
                                <!-- BPD Review / Tinjauan BPD -->
                                <svg
                                    v-else-if="item.icon === 'review'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                                    />
                                </svg>
                                <!-- Citizen Reports / Laporan warga -->
                                <svg
                                    v-else-if="item.icon === 'reports'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M7 8h10M7 12h6m-9 8l3.5-3H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v14z"
                                    />
                                </svg>
                                <!-- Public Page / Halaman publik -->
                                <svg
                                    v-else
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                    />
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                    />
                                </svg>

                                <span :class="['truncate', sidebarCollapsed && 'md:sr-only']">
                                    {{ item.label }}
                                </span>
                            </Link>
                        </div>
                    </slot>
                </div>

                <!-- Sidebar Footer: Profile Card -->
                <div class="relative shrink-0 border-t border-stroke p-3">
                    <slot name="sidebarFooter">
                        <div
                            :class="[
                                'flex items-center gap-3 rounded-md p-1.5',
                                sidebarCollapsed && 'md:justify-center md:p-0',
                            ]"
                        >
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-subtle text-sm font-semibold text-primary"
                                aria-hidden="true"
                            >
                                {{ userInitials }}
                            </span>

                            <div :class="['min-w-0 flex-1', sidebarCollapsed && 'md:hidden']">
                                <p class="truncate text-sm font-medium text-content">{{ userName }}</p>
                                <p class="truncate text-sm text-content-secondary">{{ userSubtitle }}</p>
                            </div>

                            <button
                                type="button"
                                :class="[
                                    'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md text-content-secondary transition-colors hover:bg-surface-muted hover:text-content md:h-8 md:w-8',
                                    sidebarCollapsed && 'md:hidden',
                                ]"
                                :aria-label="appNav.sidebar.profileMenu"
                                :aria-expanded="profileMenuOpen"
                                @click="profileMenuOpen = !profileMenuOpen"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <circle cx="10" cy="4" r="1.5" />
                                    <circle cx="10" cy="10" r="1.5" />
                                    <circle cx="10" cy="16" r="1.5" />
                                </svg>
                            </button>
                        </div>

                        <!-- Profile actions popover (shadow-sm allowed for floating dropdown per DESIGN.md §5) -->
                        <div
                            v-if="profileMenuOpen"
                            class="absolute right-3 bottom-16 z-40 w-48 rounded-lg border border-stroke bg-surface p-1.5 shadow-sm"
                            role="menu"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                class="flex h-11 w-full items-center gap-2 rounded-md px-3 text-left text-sm font-medium text-negative transition-colors hover:bg-negative-subtle md:h-10"
                                @click="handleLogout"
                            >
                                <svg
                                    class="h-4 w-4 shrink-0"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1"
                                    />
                                </svg>
                                <span>{{ appNav.sidebar.logout }}</span>
                            </button>
                        </div>
                    </slot>
                </div>
            </nav>

            <!-- Overlay for mobile sidebar drawer -->
            <div
                v-if="mobileDrawerOpen"
                class="fixed inset-0 z-20 bg-content/50 md:hidden"
                aria-hidden="true"
                @click="closeMobileDrawer"
            />

            <!-- Main Column (independent scroll pane on desktop so sidebar never scrolls) -->
            <div class="flex min-w-0 flex-1 flex-col md:min-h-0 md:overflow-y-auto">
                <!-- Topbar (h-16, bg-surface, border-b border-stroke, no shadow) -->
                <header
                    v-if="showTopbar"
                    class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-stroke bg-surface px-4 sm:px-6"
                >
                    <!-- Left: Mobile menu button + Search input -->
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <button
                            type="button"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md border border-stroke bg-surface text-content-secondary transition-colors hover:bg-surface-muted hover:text-content md:hidden"
                            :aria-expanded="mobileDrawerOpen"
                            aria-controls="app-sidebar"
                            :aria-label="appNav.sidebar.openMenu"
                            @click="toggleMobileDrawer"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <div v-if="showSearch" class="relative w-full max-w-md min-w-0">
                            <label for="app-topbar-search" class="sr-only">
                                {{ appNav.topbar.searchLabel }}
                            </label>
                            <svg
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-content-tertiary"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"
                                />
                            </svg>
                            <input
                                id="app-topbar-search"
                                type="search"
                                :value="search"
                                :placeholder="appNav.topbar.searchPlaceholder"
                                class="h-11 w-full rounded-md border border-stroke-strong bg-surface pr-3 pl-9 text-sm text-content placeholder:text-content-tertiary md:h-10"
                                @input="onSearchInput"
                            />
                        </div>

                        <div
                            v-else-if="$slots.breadcrumb"
                            class="hidden items-center gap-2 text-sm text-content-secondary md:flex"
                        >
                            <slot name="breadcrumb" />
                        </div>
                    </div>

                    <!-- Right: Period selector, Filter button, Notification bell, single primary action slot -->
                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        <div v-if="showPeriod" class="hidden lg:block">
                            <label for="app-topbar-period" class="sr-only">
                                {{ appNav.topbar.periodLabel }}
                            </label>
                            <select
                                id="app-topbar-period"
                                :value="period"
                                class="h-10 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium text-content"
                                @change="onPeriodChange"
                            >
                                <option v-for="opt in appNav.topbar.periods" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>

                        <button
                            v-if="showFilter"
                            type="button"
                            class="hidden h-10 items-center gap-2 rounded-md border border-stroke-strong bg-surface px-3 text-sm font-medium text-content transition-colors hover:bg-surface-muted sm:inline-flex"
                            @click="emit('filter')"
                        >
                            <svg
                                class="h-4 w-4 shrink-0 text-content-secondary"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18l-7 8v6l-4 2v-8L3 4z" />
                            </svg>
                            <span>{{ appNav.topbar.filter }}</span>
                        </button>

                        <button
                            v-if="showNotifications"
                            type="button"
                            class="relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md border border-stroke bg-surface text-content-secondary transition-colors hover:bg-surface-muted hover:text-content md:h-10 md:w-10"
                            :aria-label="notificationsAriaLabel"
                            @click="emit('notifications')"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0h6z"
                                />
                            </svg>
                            <span
                                v-if="unreadNotifications > 0"
                                class="absolute top-2 right-2 h-2 w-2 rounded-full bg-negative-solid"
                                aria-hidden="true"
                            />
                        </button>

                        <!-- Single primary action slot (with backward-compatible headerActions fallback) -->
                        <div v-if="$slots.topbarAction || $slots.headerActions" class="flex shrink-0 items-center">
                            <slot name="topbarAction">
                                <slot name="headerActions" />
                            </slot>
                        </div>
                    </div>
                </header>

                <!-- Main Content -->
                <main class="flex-1 px-4 py-6 sm:px-6">
                    <div class="mx-auto w-full max-w-7xl">
                        <PageHeader
                            v-if="pageTitle && pageDescription"
                            :title="pageTitle"
                            :description="pageDescription"
                            :breadcrumbs="breadcrumbs"
                        >
                            <template v-if="$slots.breadcrumb" #breadcrumb>
                                <slot name="breadcrumb" />
                            </template>
                            <template v-if="$slots.pageActions" #actions>
                                <slot name="pageActions" />
                            </template>
                        </PageHeader>

                        <slot />
                    </div>
                </main>
            </div>
        </div>
    </div>
</template>
