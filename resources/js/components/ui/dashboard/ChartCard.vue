<script setup lang="ts">
// ChartCard: calm stacked bar or donut chart inside a standard Card. docs/DESIGN.md §2, §8.3, §12.
// - Max 3 series per chart: primary (bottom), stroke (top), info-solid.
// - Stacked bar chart: 40 px bar width, 2 px gap between stacked segments, top corners rx 6,
//   full-height category track (surface-muted -> primary-subtle on hover/focus), 3 integer Y ticks,
//   solid 1 px horizontal grid (stroke 60% opacity), no zero labels, total above bar.
// - Entrance animation: 400 ms cubic-bezier(0.22, 1, 0.36, 1) with 40 ms stagger per category;
//   150 ms hover transitions; all disabled under prefers-reduced-motion.
// - Height: 200 px on mobile, 240 px on sm+. All-zero data renders compact EmptyState.
// - Always renders an sr-only summary and data table for screen readers.

import { computed, ref } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader, { type CardSegment } from '@/components/ui/dashboard/CardHeader.vue';
import type { StatDelta } from '@/components/ui/dashboard/StatCard.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import { formatNumber } from '@/lib/format';
import { desaSummary } from '@/lib/labels';

export type ChartToken = 'primary' | 'stroke' | 'info' | 'positive' | 'negative' | 'warning' | 'muted';

export interface BarSeries {
    key: string;
    label: string;
    color?: ChartToken;
}

export interface BarDatum {
    label: string;
    values: Record<string, number>;
    tooltipDetail?: string;
}

export interface DonutSegment {
    label: string;
    value: number;
    valueLabel?: string;
    color?: ChartToken;
}

interface Props {
    title: string;
    subtitle?: string;
    type: 'bar' | 'donut';
    /** Bar chart props */
    series?: BarSeries[];
    barData?: BarDatum[];
    /** Donut chart props */
    donutSegments?: DonutSegment[];
    donutCenterValue?: string;
    donutCenterLabel?: string;
    /** Footer summary (bottom-right) */
    summaryLabel?: string;
    summaryValue?: string;
    summaryDelta?: StatDelta | null;
    /** CardHeader controls */
    segments?: CardSegment[];
    activeSegment?: string;
    viewAllHref?: string;
    viewAllLabel?: string;
    showActionMenu?: boolean;
    /** Empty state copy */
    emptyTitle?: string;
    emptyDescription?: string;
    /** Screen-reader summary */
    ariaSummary?: string;
}

const props = withDefaults(defineProps<Props>(), {
    subtitle: undefined,
    series: () => [],
    barData: () => [],
    donutSegments: () => [],
    donutCenterValue: undefined,
    donutCenterLabel: undefined,
    summaryLabel: undefined,
    summaryValue: undefined,
    summaryDelta: null,
    segments: () => [],
    activeSegment: undefined,
    viewAllHref: undefined,
    viewAllLabel: 'Lihat semua',
    showActionMenu: false,
    emptyTitle: desaSummary.charts.emptyTitle,
    emptyDescription: desaSummary.charts.emptyDescription,
    ariaSummary: undefined,
});

const emit = defineEmits<{
    'update:activeSegment': [value: string];
    actionClick: [];
}>();

const activeBarIndex = ref<number | null>(null);

const tokenCssVar: Record<ChartToken, string> = {
    primary: 'var(--color-primary)',
    stroke: 'var(--color-stroke)',
    info: 'var(--color-info-solid)',
    positive: 'var(--color-positive-solid)',
    negative: 'var(--color-negative-solid)',
    warning: 'var(--color-warning-solid)',
    muted: 'var(--color-surface-muted)',
};

const tokenDotClass: Record<ChartToken, string> = {
    primary: 'bg-primary',
    stroke: 'bg-stroke',
    info: 'bg-info-solid',
    positive: 'bg-positive-solid',
    negative: 'bg-negative-solid',
    warning: 'bg-warning-solid',
    muted: 'bg-surface-muted',
};

const defaultSeriesOrder: ChartToken[] = ['primary', 'stroke', 'info'];

// DESIGN.md §2: max 3 series per chart.
const cappedSeries = computed(() =>
    props.series.slice(0, 3).map((s, idx) => ({
        ...s,
        resolvedColor: s.color ?? defaultSeriesOrder[idx] ?? 'primary',
    })),
);

// Geometry constants for SVG coordinate system (matches 240 px height on desktop)
const svgWidth = 640;
const svgHeight = 240;
const plotLeft = 44;
const plotRight = 628;
const plotTop = 28;
const plotBottom = 204;
const plotHeight = plotBottom - plotTop; // 176 px
const plotWidth = plotRight - plotLeft; // 584 px
const barWidth = 40;
const stackGap = 2;
const topCornerRadius = 6;

const categoryTotals = computed(() =>
    props.barData.map((datum) =>
        cappedSeries.value.reduce((sum, s) => sum + Math.max(0, Math.round(datum.values[s.key] ?? 0)), 0),
    ),
);

const maxStackedTotal = computed(() => {
    let max = 0;
    for (const total of categoryTotals.value) {
        if (total > max) {
            max = total;
        }
    }
    return max;
});

// 3 integer Y-axis labels: [niceMax, niceMax / 2, 0]
const niceMax = computed(() => {
    const raw = maxStackedTotal.value;
    if (raw <= 2) {
        return 2;
    }
    if (raw <= 10) {
        return Math.ceil(raw / 2) * 2;
    }
    const magnitude = Math.pow(10, Math.floor(Math.log10(raw)));
    const step = magnitude >= 10 ? magnitude / 2 : 2;
    const rounded = Math.ceil(raw / step) * step;
    return rounded % 2 === 0 ? rounded : rounded + 1;
});

const yTicks = computed(() => [
    { value: niceMax.value, y: plotTop },
    { value: niceMax.value / 2, y: plotTop + plotHeight / 2 },
    { value: 0, y: plotBottom },
]);

interface StackedSegmentRect {
    key: string;
    color: ChartToken;
    x: number;
    y: number;
    height: number;
    path: string;
}

interface ComputedBarColumn {
    label: string;
    total: number;
    centerX: number;
    trackX: number;
    topY: number;
    segments: StackedSegmentRect[];
    ariaLabel: string;
    datum: BarDatum;
}

function roundedTopRectPath(x: number, y: number, w: number, h: number, radius: number): string {
    const r = Math.min(radius, w / 2, h);
    if (r <= 0) {
        return `M${x},${y} h${w} v${h} h-${w} Z`;
    }
    return `M${x},${y + r} Q${x},${y} ${x + r},${y} H${x + w - r} Q${x + w},${y} ${x + w},${y + r} V${y + h} H${x} Z`;
}

const computedBarColumns = computed<ComputedBarColumn[]>(() => {
    const count = Math.max(1, props.barData.length);
    const groupWidth = plotWidth / count;

    return props.barData.map((datum, dIdx) => {
        const centerX = plotLeft + (dIdx + 0.5) * groupWidth;
        const trackX = centerX - barWidth / 2;

        const nonZeroSeries = cappedSeries.value
            .map((s) => ({
                ...s,
                val: Math.max(0, Math.round(datum.values[s.key] ?? 0)),
            }))
            .filter((s) => s.val > 0);

        const total = nonZeroSeries.reduce((sum, s) => sum + s.val, 0);
        const totalGap = Math.max(0, nonZeroSeries.length - 1) * stackGap;
        const rawTotalHeight = total > 0 ? (total / niceMax.value) * plotHeight : 0;
        const usableHeight = Math.max(0, rawTotalHeight - totalGap);

        let cursorY = plotBottom;
        const segments: StackedSegmentRect[] = nonZeroSeries.map((s, idx) => {
            const isTopSegment = idx === nonZeroSeries.length - 1;
            const segHeight = Math.max(2, (s.val / total) * usableHeight);
            const segY = cursorY - segHeight;
            cursorY = segY - stackGap;

            return {
                key: s.key,
                color: s.resolvedColor,
                x: trackX,
                y: segY,
                height: segHeight,
                path: isTopSegment
                    ? roundedTopRectPath(trackX, segY, barWidth, segHeight, topCornerRadius)
                    : roundedTopRectPath(trackX, segY, barWidth, segHeight, 0),
            };
        });

        const topY = segments[segments.length - 1]?.y ?? plotBottom;

        const seriesBreakdown = cappedSeries.value
            .map((s) => `${s.label} ${formatNumber(Math.round(datum.values[s.key] ?? 0))}`)
            .join(', ');
        const ariaLabel = `${datum.label}: total ${formatNumber(total)} (${seriesBreakdown})`;

        return {
            label: datum.label,
            total,
            centerX,
            trackX,
            topY,
            segments,
            ariaLabel,
            datum,
        };
    });
});

const activeBarColumn = computed(() =>
    activeBarIndex.value !== null ? (computedBarColumns.value[activeBarIndex.value] ?? null) : null,
);

const srOnlySummary = computed(() => {
    if (props.ariaSummary) {
        return props.ariaSummary;
    }
    if (props.type === 'bar') {
        const parts = computedBarColumns.value.map((col) => col.ariaLabel);
        return `${props.title}. ${parts.join('. ')}.`;
    }
    return `${props.title}: ${computedCenterValue.value} ${props.donutCenterLabel ?? ''}`.trim();
});

// Donut geometry (14 px stroke thickness, DESIGN.md §8.3)
const donutRadius = 64;
const donutCircumference = 2 * Math.PI * donutRadius;

const donutTotal = computed(() => props.donutSegments.reduce((sum, seg) => sum + Math.max(0, seg.value), 0));

const computedDonutSegments = computed(() => {
    const total = donutTotal.value;
    let accumulated = 0;

    return props.donutSegments.map((seg, idx) => {
        const safeVal = Math.max(0, seg.value);
        const fraction = total > 0 ? safeVal / total : 0;
        const dashLength = fraction * donutCircumference;
        const dashOffset = -accumulated * donutCircumference;
        accumulated += fraction;
        const color: ChartToken = seg.color ?? (idx === 0 ? 'primary' : idx === 1 ? 'muted' : 'info');

        return {
            ...seg,
            percent: total > 0 ? Math.round(fraction * 100) : 0,
            dashArray: `${dashLength} ${donutCircumference - dashLength}`,
            dashOffset,
            resolvedColor: color,
        };
    });
});

const computedCenterValue = computed(() => {
    if (props.donutCenterValue !== undefined) {
        return props.donutCenterValue;
    }
    const primarySeg = computedDonutSegments.value[0];
    return primarySeg ? `${primarySeg.percent}%` : '0%';
});

const summaryDeltaColor = computed<'positive' | 'negative' | 'warning' | 'neutral'>(() => {
    if (!props.summaryDelta) {
        return 'neutral';
    }
    if (props.summaryDelta.tone) {
        return props.summaryDelta.tone;
    }
    return props.summaryDelta.direction === 'up' ? 'positive' : 'negative';
});

const hasData = computed(() => {
    if (props.type === 'bar') {
        return props.barData.length > 0 && cappedSeries.value.length > 0 && maxStackedTotal.value > 0;
    }
    return props.donutSegments.length > 0 && donutTotal.value > 0;
});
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
        />

        <EmptyState
            v-if="!hasData"
            :title="emptyTitle"
            :description="emptyDescription"
            illustration="search-empty"
            compact
        />

        <!-- STACKED BAR CHART -->
        <div v-else-if="type === 'bar'" class="flex flex-1 flex-col">
            <div class="relative h-[200px] w-full sm:h-[240px]">
                <!-- Tooltip (DESIGN.md §2: bg-content text-content-inverse rounded-lg shadow-sm px-3 py-2 text-sm) -->
                <div
                    v-if="activeBarColumn"
                    class="pointer-events-none absolute top-1 right-2 z-10 rounded-lg bg-content px-3 py-2 text-sm text-content-inverse shadow-sm"
                    role="status"
                >
                    <p class="font-medium">{{ activeBarColumn.label }}</p>
                    <div class="mt-1 space-y-0.5">
                        <p v-for="s in cappedSeries" :key="s.key" class="flex items-center justify-between gap-4">
                            <span class="flex items-center gap-1.5 opacity-85">
                                <span
                                    :class="['h-2 w-2 shrink-0 rounded-full', tokenDotClass[s.resolvedColor]]"
                                    aria-hidden="true"
                                />
                                <span>{{ s.label }}</span>
                            </span>
                            <span class="font-semibold tabular-nums">
                                {{ formatNumber(Math.round(activeBarColumn.datum.values[s.key] ?? 0)) }}
                            </span>
                        </p>
                    </div>
                    <p v-if="activeBarColumn.datum.tooltipDetail" class="mt-1 text-xs opacity-80">
                        {{ activeBarColumn.datum.tooltipDetail }}
                    </p>
                </div>

                <svg
                    class="h-full w-full"
                    :viewBox="`0 0 ${svgWidth} ${svgHeight}`"
                    role="img"
                    :aria-label="srOnlySummary"
                >
                    <!-- 3 solid horizontal grid lines (1 px stroke at 60% opacity, no dashes, no vertical lines) -->
                    <g v-for="tick in yTicks" :key="tick.value">
                        <line
                            :x1="plotLeft"
                            :x2="plotRight"
                            :y1="tick.y"
                            :y2="tick.y"
                            stroke="var(--color-stroke)"
                            stroke-opacity="0.6"
                            stroke-width="1"
                        />
                        <text
                            :x="plotLeft - 10"
                            :y="tick.y + 4"
                            text-anchor="end"
                            fill="var(--color-content-secondary)"
                            class="text-xs tabular-nums"
                        >
                            {{ formatNumber(tick.value) }}
                        </text>
                    </g>

                    <!-- Stacked bar columns -->
                    <g
                        v-for="(col, dIdx) in computedBarColumns"
                        :key="col.label"
                        tabindex="0"
                        role="graphics-symbol"
                        :aria-label="col.ariaLabel"
                        class="chart-bar-group cursor-pointer outline-none"
                        :style="{ opacity: activeBarIndex === null || activeBarIndex === dIdx ? 1 : 0.4 }"
                        @mouseenter="activeBarIndex = dIdx"
                        @mouseleave="activeBarIndex = null"
                        @focus="activeBarIndex = dIdx"
                        @blur="activeBarIndex = null"
                    >
                        <!-- Full-height background track per category (surface-muted -> primary-subtle on active) -->
                        <rect
                            :x="col.trackX"
                            :y="plotTop"
                            :width="barWidth"
                            :height="plotHeight"
                            :rx="topCornerRadius"
                            class="chart-bar-track"
                            :fill="
                                activeBarIndex === dIdx ? 'var(--color-primary-subtle)' : 'var(--color-surface-muted)'
                            "
                        />

                        <!-- Stacked segments growing upward from baseline -->
                        <g
                            class="chart-bar-stack"
                            :style="{
                                transformOrigin: `${col.centerX}px ${plotBottom}px`,
                                animationDelay: `${dIdx * 40}ms`,
                            }"
                        >
                            <path
                                v-for="seg in col.segments"
                                :key="seg.key"
                                :d="seg.path"
                                :fill="tokenCssVar[seg.color]"
                            />
                        </g>

                        <!-- Total value above bar (hidden when 0) -->
                        <text
                            v-if="col.total > 0"
                            :x="col.centerX"
                            :y="Math.max(16, col.topY - 8)"
                            text-anchor="middle"
                            fill="var(--color-content)"
                            class="text-sm font-medium tabular-nums"
                        >
                            {{ formatNumber(col.total) }}
                        </text>

                        <!-- Category label -->
                        <text
                            :x="col.centerX"
                            :y="plotBottom + 22"
                            text-anchor="middle"
                            fill="var(--color-content-secondary)"
                            class="text-xs"
                        >
                            {{ col.label }}
                        </text>
                    </g>
                </svg>
            </div>

            <!-- Bottom row: Legend left (visible series only) + Summary total right -->
            <div class="mt-4 flex flex-wrap items-end justify-between gap-4 border-t border-stroke pt-4">
                <div class="flex flex-wrap items-center gap-4">
                    <div v-for="s in cappedSeries" :key="s.key" class="flex items-center gap-2 text-sm text-content">
                        <span :class="['h-2 w-2 rounded-full', tokenDotClass[s.resolvedColor]]" aria-hidden="true" />
                        <span>{{ s.label }}</span>
                    </div>
                </div>

                <div v-if="summaryValue" class="flex flex-wrap items-baseline gap-2 text-right">
                    <span v-if="summaryLabel" class="text-sm text-content-secondary">{{ summaryLabel }}</span>
                    <span class="text-xl font-bold text-content tabular-nums">{{ summaryValue }}</span>
                    <Badge v-if="summaryDelta" :color="summaryDeltaColor">
                        {{ summaryDelta.value }}
                    </Badge>
                </div>
            </div>
        </div>

        <!-- DONUT CHART -->
        <div v-else class="flex flex-1 flex-col justify-between gap-6">
            <div class="flex flex-col items-center gap-6 sm:flex-row">
                <div class="relative h-40 w-40 shrink-0">
                    <svg
                        class="h-full w-full -rotate-90"
                        viewBox="0 0 160 160"
                        role="img"
                        :aria-label="ariaSummary ?? `Grafik donut ${title}`"
                    >
                        <circle
                            cx="80"
                            cy="80"
                            :r="donutRadius"
                            fill="none"
                            stroke="var(--color-surface-muted)"
                            stroke-width="14"
                        />
                        <circle
                            v-for="seg in computedDonutSegments"
                            :key="seg.label"
                            cx="80"
                            cy="80"
                            :r="donutRadius"
                            fill="none"
                            :stroke="tokenCssVar[seg.resolvedColor]"
                            stroke-width="14"
                            :stroke-dasharray="seg.dashArray"
                            :stroke-dashoffset="seg.dashOffset"
                        />
                    </svg>
                    <div
                        class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center"
                    >
                        <span class="text-3xl font-bold text-content tabular-nums">{{ computedCenterValue }}</span>
                        <span v-if="donutCenterLabel" class="text-sm text-content-secondary">
                            {{ donutCenterLabel }}
                        </span>
                    </div>
                </div>

                <!-- Side legend: dot, percent, label, right-aligned value (DESIGN.md §8.3) -->
                <ul class="w-full min-w-0 flex-1 space-y-2.5">
                    <li
                        v-for="seg in computedDonutSegments"
                        :key="seg.label"
                        class="flex items-center justify-between gap-3 text-sm"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <span
                                :class="['h-2 w-2 shrink-0 rounded-full', tokenDotClass[seg.resolvedColor]]"
                                aria-hidden="true"
                            />
                            <span class="shrink-0 font-medium text-content tabular-nums">{{ seg.percent }}%</span>
                            <span class="truncate text-content-secondary">{{ seg.label }}</span>
                        </span>
                        <span class="shrink-0 font-medium text-content tabular-nums">
                            {{ seg.valueLabel ?? seg.value }}
                        </span>
                    </li>
                </ul>
            </div>

            <div v-if="$slots.footer" class="mt-auto border-t border-stroke pt-4">
                <slot name="footer" />
            </div>
        </div>

        <!-- Screen-reader summary & alternative table (DESIGN.md §8.3 & §12) -->
        <p v-if="hasData" class="sr-only">{{ srOnlySummary }}</p>
        <table v-if="hasData" class="sr-only">
            <caption>
                {{
                    ariaSummary ?? title
                }}
            </caption>
            <template v-if="type === 'bar'">
                <thead>
                    <tr>
                        <th scope="col">Kategori</th>
                        <th v-for="s in cappedSeries" :key="s.key" scope="col">{{ s.label }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="datum in barData" :key="datum.label">
                        <th scope="row">{{ datum.label }}</th>
                        <td v-for="s in cappedSeries" :key="s.key">
                            {{ formatNumber(Math.round(datum.values[s.key] ?? 0)) }}
                        </td>
                    </tr>
                </tbody>
            </template>
            <template v-else>
                <thead>
                    <tr>
                        <th scope="col">Kategori</th>
                        <th scope="col">Persentase</th>
                        <th scope="col">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="seg in computedDonutSegments" :key="seg.label">
                        <th scope="row">{{ seg.label }}</th>
                        <td>{{ seg.percent }}%</td>
                        <td>{{ seg.valueLabel ?? seg.value }}</td>
                    </tr>
                </tbody>
            </template>
        </table>
    </Card>
</template>

<style scoped>
.chart-bar-group {
    transition: opacity 150ms ease;
}

.chart-bar-track {
    transition: fill 150ms ease;
}

.chart-bar-stack {
    animation: chart-bar-grow 400ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes chart-bar-grow {
    from {
        transform: scaleY(0);
    }
    to {
        transform: scaleY(1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .chart-bar-group,
    .chart-bar-track {
        transition: none;
    }

    .chart-bar-stack {
        animation: none;
    }
}
</style>
