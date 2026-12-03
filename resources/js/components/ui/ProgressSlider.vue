<script setup lang="ts">
// ProgressSlider: accessible progress percentage selector with large value display,
// custom 20 px thumb, tick markers, numeric input, and quick-step buttons (0/25/50/75/100).
// docs/DESIGN.md §8.14 & §12.

import { computed } from 'vue';
import { formatNumber } from '@/lib/format';

interface Props {
    modelValue: number;
    id?: string;
    label?: string;
    min?: number;
    max?: number;
    disabled?: boolean;
    startLabel?: string;
    endLabel?: string;
}

const props = withDefaults(defineProps<Props>(), {
    id: 'progress-slider',
    label: 'Persentase progres',
    min: 0,
    max: 100,
    disabled: false,
    startLabel: 'Mulai',
    endLabel: 'Selesai',
});

const emit = defineEmits<{
    'update:modelValue': [value: number];
}>();

const quickSteps = [0, 25, 50, 75, 100] as const;

const clampedValue = computed(() => Math.min(props.max, Math.max(props.min, Math.round(props.modelValue || 0))));

const fillPercent = computed(() => {
    const range = Math.max(1, props.max - props.min);
    return ((clampedValue.value - props.min) / range) * 100;
});

function updateValue(raw: number): void {
    if (Number.isNaN(raw)) {
        return;
    }
    const next = Math.min(props.max, Math.max(props.min, Math.round(raw)));
    emit('update:modelValue', next);
}

function handleRangeInput(event: Event): void {
    const target = event.target as HTMLInputElement;
    updateValue(Number(target.value));
}

function handleNumberInput(event: Event): void {
    const target = event.target as HTMLInputElement;
    if (target.value === '') {
        return;
    }
    updateValue(Number(target.value));
}
</script>

<template>
    <div class="space-y-4">
        <!-- Label left + large primary value right -->
        <div class="flex items-baseline justify-between gap-3">
            <label :for="id" class="text-sm font-medium text-content">
                {{ label }}
            </label>
            <span class="text-2xl font-bold text-primary tabular-nums">{{ formatNumber(clampedValue) }}%</span>
        </div>

        <!-- Custom range slider with filled track & 20 px thumb -->
        <div class="relative flex items-center py-2">
            <div class="pointer-events-none relative h-2 w-full overflow-hidden rounded-full bg-surface-muted">
                <div
                    class="progress-slider-fill h-full rounded-full bg-primary"
                    :style="{ width: `${fillPercent}%` }"
                />
            </div>

            <input
                :id="id"
                type="range"
                :min="min"
                :max="max"
                step="1"
                :value="clampedValue"
                :disabled="disabled"
                :aria-valuetext="`${formatNumber(clampedValue)} persen`"
                class="progress-slider-input absolute inset-0 h-full w-full cursor-pointer appearance-none bg-transparent disabled:cursor-not-allowed disabled:opacity-50"
                @input="handleRangeInput"
            />
        </div>

        <!-- Tick dots (0, 25, 50, 75, 100) + aligned labels only at 0%, 50%, 100% -->
        <div class="relative h-8" aria-hidden="true">
            <div
                v-for="tick in quickSteps"
                :key="tick"
                class="absolute top-0 flex flex-col items-center"
                :style="{
                    left: `${tick}%`,
                    transform: tick === 0 ? 'translateX(0)' : tick === 100 ? 'translateX(-100%)' : 'translateX(-50%)',
                }"
            >
                <span :class="['h-1.5 w-1.5 rounded-full', clampedValue >= tick ? 'bg-primary' : 'bg-stroke-strong']" />
                <span
                    v-if="tick === 0 || tick === 50 || tick === 100"
                    class="mt-1 text-sm whitespace-nowrap text-content-secondary tabular-nums"
                >
                    <template v-if="tick === 0">0% ({{ startLabel }})</template>
                    <template v-else-if="tick === 50">50%</template>
                    <template v-else>100% ({{ endLabel }})</template>
                </span>
            </div>
        </div>

        <!-- Quick step buttons + compact numeric input -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Langkah cepat persentase progres">
                <button
                    v-for="stepVal in quickSteps"
                    :key="stepVal"
                    type="button"
                    :disabled="disabled"
                    :aria-pressed="clampedValue === stepVal"
                    :class="[
                        'inline-flex h-8 items-center justify-center rounded-md px-2.5 text-sm font-medium whitespace-nowrap tabular-nums transition-colors duration-150',
                        clampedValue === stepVal
                            ? 'bg-primary-subtle text-primary'
                            : 'text-primary hover:bg-primary-subtle',
                        disabled && 'cursor-not-allowed opacity-50',
                    ]"
                    @click="updateValue(stepVal)"
                >
                    {{ stepVal }}%
                </button>
            </div>

            <div class="flex items-center gap-1.5">
                <label :for="`${id}-number`" class="sr-only">{{ label }} (angka)</label>
                <input
                    :id="`${id}-number`"
                    type="number"
                    :min="min"
                    :max="max"
                    step="1"
                    :value="clampedValue"
                    :disabled="disabled"
                    class="h-9 w-20 rounded-md border border-stroke-strong bg-surface px-2.5 text-right text-sm font-medium text-content tabular-nums disabled:bg-surface-muted"
                    @input="handleNumberInput"
                />
                <span class="text-sm font-medium text-content-secondary">%</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.progress-slider-fill {
    transition: width 150ms ease;
}

.progress-slider-input::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 20px;
    height: 20px;
    border-radius: 9999px;
    background-color: var(--color-surface);
    border: 2px solid var(--color-primary);
    cursor: pointer;
    transition: transform 150ms ease;
}

.progress-slider-input::-moz-range-thumb {
    width: 20px;
    height: 20px;
    border-radius: 9999px;
    background-color: var(--color-surface);
    border: 2px solid var(--color-primary);
    cursor: pointer;
    transition: transform 150ms ease;
}

.progress-slider-input:focus-visible::-webkit-slider-thumb {
    outline: 2px solid var(--color-primary);
    outline-offset: 2px;
}

.progress-slider-input:focus-visible::-moz-range-thumb {
    outline: 2px solid var(--color-primary);
    outline-offset: 2px;
}

@media (prefers-reduced-motion: reduce) {
    .progress-slider-fill,
    .progress-slider-input::-webkit-slider-thumb,
    .progress-slider-input::-moz-range-thumb {
        transition: none;
    }
}
</style>
