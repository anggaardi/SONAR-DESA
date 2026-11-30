<script setup lang="ts">
// ChartCard: calm bar or donut chart inside a standard Card. docs/DESIGN.md §2 (Warna grafik) & §8.3.
// - Max 3 series per chart: primary, stroke, info-solid (or semantic status solid for status charts).
// - Bar chart: 240-288 px height, dashed horizontal grid (stroke), text-xs axis labels, tooltip (bg-content).
// - Donut chart: 14 px ring thickness, center percentage + label, side legend with tabular-nums.
// - Always renders an sr-only data table for screen readers.

import { computed, ref } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader, { type CardSegment } from '@/components/ui/dashboard/CardHeader.vue';
import type { StatDelta } from '@/components/ui/dashboard/StatCard.vue';
import EmptyState from '@/components/ui/EmptyState.vue';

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

const maxBarValue = computed(() => {
    let max = 0;
    for (const row of props.barData) {
        for (const s of cappedSeries.value) {
            const v = row.values[s.key] ?? 0;
            if (v > max) {
                max = v;
            }
        }
    }
    return max;
});

// DESIGN.md §8.3: integer Y-axis ticks (4-5 gridlines) for count data.
const yTicks = computed(() => {
    const rawMax = Math.max(1, Math.ceil(maxBarValue.value));
    const step = Math.max(1, Math.ceil(rawMax / 4));
    const top = step * 4;
    return [top, step * 3, step * 2, step, 0];
});

const chartTopScale = computed(() => yTicks.value[0] || 4);

// DESIGN.md §8.3: bar width minimum 32 px, uniform across series.
const barPlotWidth = 584;
const barGap = 6;
const barWidth = computed(() => {
    const groupCount = Math.max(1, props.barData.length);
    const seriesCount = Math.max(1, cappedSeries.value.length);
    const groupWidth = barPlotWidth / groupCount;
    const fitted = Math.floor((groupWidth - 20 - (seriesCount - 1) * barGap) / seriesCount);
    return Math.max(32, Math.min(48, fitted));
});

function barX(dIdx: number, sIdx: number): number {
    const groupCount = Math.max(1, props.barData.length);
    const seriesCount = Math.max(1, cappedSeries.value.length);
    const groupWidth = barPlotWidth / groupCount;
    const totalBarsWidth = seriesCount * barWidth.value + (seriesCount - 1) * barGap;
    const groupStart = 44 + dIdx * groupWidth + (groupWidth - totalBarsWidth) / 2;
    return groupStart + sIdx * (barWidth.value + barGap);
}

function barHeight(value: number): number {
    return Math.max(0, (Math.max(0, value) / chartTopScale.value) * 176);
}

function barY(value: number): number {
    return 204 - barHeight(value);
}

const activeBarDatum = computed(() =>
    activeBarIndex.value !== null ? (props.barData[activeBarIndex.value] ?? null) : null,
);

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

const summaryDeltaColor = computed<'positive' | 'negative' | 'neutral'>(() => {
    if (!props.summaryDelta) {
        return 'neutral';
    }
    if (props.summaryDelta.tone) {
        return props.summaryDelta.tone;
    }
    return props.summaryDelta.direction === 'up' ? 'positive' : 'negative';
});

const hasData = computed(() =>
    props.type === 'bar' ? props.barData.length > 0 && cappedSeries.value.length > 0 : props.donutSegments.length > 0,
);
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
            title="Belum ada data grafik"
            description="Grafik akan tampil otomatis setelah data tersedia."
            illustration="search-empty"
            compact
        />

        <!-- BAR CHART -->
        <div v-else-if="type === 'bar'" class="flex flex-1 flex-col">
            <div class="relative h-64 w-full">
                <!-- Tooltip (DESIGN.md §2: bg-content text-content-inverse rounded-lg shadow-sm px-3 py-2 text-sm) -->
                <div
                    v-if="activeBarDatum"
                    class="pointer-events-none absolute top-1 right-2 z-10 rounded-lg bg-content px-3 py-2 text-sm text-content-inverse shadow-sm"
                    role="status"
                >
                    <p class="font-medium">{{ activeBarDatum.label }}</p>
                    <div class="mt-1 space-y-0.5">
                        <p v-for="s in cappedSeries" :key="s.key" class="flex items-center justify-between gap-4">
                            <span class="opacity-85">{{ s.label }}</span>
                            <span class="font-semibold tabular-nums">{{ activeBarDatum.values[s.key] ?? 0 }}</span>
                        </p>
                    </div>
                    <p v-if="activeBarDatum.tooltipDetail" class="mt-1 text-xs opacity-80">
                        {{ activeBarDatum.tooltipDetail }}
                    </p>
                </div>

                <svg
                    class="h-full w-full"
                    viewBox="0 0 640 248"
                    role="img"
                    :aria-label="ariaSummary ?? `Grafik batang ${title}`"
                >
                    <!-- Horizontal dashed grid lines (5 integer lines: top..0) -->
                    <g v-for="(tick, tickIdx) in yTicks" :key="tickIdx">
                        <line
                            x1="40"
                            x2="632"
                            :y1="28 + tickIdx * 44"
                            :y2="28 + tickIdx * 44"
                            stroke="var(--color-stroke)"
                            stroke-width="1"
                            stroke-dasharray="4 4"
                        />
                        <text
                            x="32"
                            :y="32 + tickIdx * 44"
                            text-anchor="end"
                            fill="var(--color-content-secondary)"
                            class="text-xs tabular-nums"
                        >
                            {{ tick }}
                        </text>
                    </g>

                    <!-- Bar groups (min width 32 px + value labels above bars) -->
                    <g
                        v-for="(datum, dIdx) in barData"
                        :key="datum.label"
                        tabindex="0"
                        class="cursor-pointer outline-none"
                        @mouseenter="activeBarIndex = dIdx"
                        @mouseleave="activeBarIndex = null"
                        @focus="activeBarIndex = dIdx"
                        @blur="activeBarIndex = null"
                    >
                        <rect
                            :x="44 + (dIdx * barPlotWidth) / barData.length"
                            y="16"
                            :width="Math.max(32, barPlotWidth / barData.length - 4)"
                            height="192"
                            fill="transparent"
                        />
                        <template v-for="(s, sIdx) in cappedSeries" :key="s.key">
                            <rect
                                :x="barX(dIdx, sIdx)"
                                :y="barY(datum.values[s.key] ?? 0)"
                                :width="barWidth"
                                :height="barHeight(datum.values[s.key] ?? 0)"
                                rx="2"
                                :fill="tokenCssVar[s.resolvedColor]"
                                :opacity="activeBarIndex === null || activeBarIndex === dIdx ? 1 : 0.65"
                            />
                            <text
                                :x="barX(dIdx, sIdx) + barWidth / 2"
                                :y="Math.max(18, barY(datum.values[s.key] ?? 0) - 6)"
                                text-anchor="middle"
                                fill="var(--color-content-secondary)"
                                class="text-xs font-medium tabular-nums"
                            >
                                {{ Math.round(datum.values[s.key] ?? 0) }}
                            </text>
                        </template>
                        <text
                            :x="44 + ((dIdx + 0.5) * barPlotWidth) / barData.length"
                            y="232"
                            text-anchor="middle"
                            fill="var(--color-content-secondary)"
                            class="text-xs"
                        >
                            {{ datum.label }}
                        </text>
                    </g>
                </svg>
            </div>

            <!-- Bottom row: Legend left + Summary total right (DESIGN.md §8.3) -->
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

        <!-- Screen-reader accessible alternative table (DESIGN.md §8.3) -->
        <table v-if="hasData" class="sr-only">
            <caption>
                {{
                    ariaSummary ?? title
                }}
            </caption>
            <template v-if="type === 'bar'">
                <thead>
                    <tr>
                        <th scope="col">Label</th>
                        <th v-for="s in cappedSeries" :key="s.key" scope="col">{{ s.label }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="datum in barData" :key="datum.label">
                        <th scope="row">{{ datum.label }}</th>
                        <td v-for="s in cappedSeries" :key="s.key">{{ datum.values[s.key] ?? 0 }}</td>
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
