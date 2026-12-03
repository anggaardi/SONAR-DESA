<script setup lang="ts">
// TotalCheck: RAB total comparison using SummaryList + standard 44 px Checkbox.
// docs/DESIGN.md §9.5.

import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/dashboard/CardHeader.vue';
import SummaryList from '@/components/ui/SummaryList.vue';
import { formatRupiah } from '@/lib/format';
import { auditReview } from '@/lib/labels';

interface Props {
    writtenTotalRp: number | null;
    calculatedTotalRp: number;
    diffRp: number;
    isMatch: boolean;
    totalAck: boolean;
    isAcking: boolean;
}

defineProps<Props>();

const emit = defineEmits<{
    ackTotal: [];
}>();
</script>

<template>
    <Card padding="app" class="flex flex-col gap-4">
        <CardHeader :title="auditReview.totalCheck.title" :subtitle="auditReview.totalCheck.subtitle" />

        <SummaryList>
            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                <dt class="text-sm font-medium text-content-secondary">
                    {{ auditReview.totalCheck.writtenTotal }}
                </dt>
                <dd class="text-sm font-semibold text-content tabular-nums">
                    {{ formatRupiah(writtenTotalRp ?? calculatedTotalRp) }}
                </dd>
            </div>

            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                <dt class="text-sm font-medium text-content-secondary">
                    {{ auditReview.totalCheck.calculatedTotal }}
                </dt>
                <dd class="text-sm font-semibold text-content tabular-nums">
                    {{ formatRupiah(calculatedTotalRp) }}
                </dd>
            </div>

            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                <dt class="text-sm font-medium text-content-secondary">
                    {{ auditReview.totalCheck.diff }}
                </dt>
                <dd class="flex flex-wrap items-center gap-2 text-sm font-semibold text-content tabular-nums">
                    <span>{{ formatRupiah(diffRp) }}</span>
                    <Badge v-if="isMatch" color="positive">
                        {{ auditReview.totalCheck.matchBadge }}
                    </Badge>
                    <Badge v-else-if="totalAck" color="positive">
                        {{ auditReview.totalCheck.ackConfirmedBadge }}
                    </Badge>
                    <Badge v-else color="warning">
                        {{ auditReview.totalCheck.diffBadge }}
                    </Badge>
                </dd>
            </div>
        </SummaryList>

        <label
            v-if="!isMatch && !totalAck"
            class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-sm font-medium text-content"
        >
            <input
                type="checkbox"
                class="h-5 w-5 shrink-0 rounded-sm border border-stroke-strong accent-primary"
                :disabled="isAcking"
                @change="emit('ackTotal')"
            />
            <span>{{ isAcking ? auditReview.totalCheck.ackSaving : auditReview.totalCheck.ackLabel }}</span>
        </label>
    </Card>
</template>
