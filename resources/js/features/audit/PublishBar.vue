<script setup lang="ts">
// PublishBar: wraps StickyActionBar for Periksa rincian RAB. docs/DESIGN.md §8.10 & §9.5.
// Single primary button on the screen; disabled reason is neutral with info icon.

import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Button from '@/components/ui/Button.vue';
import StickyActionBar from '@/components/ui/dashboard/StickyActionBar.vue';
import { formatNumber, formatRupiah } from '@/lib/format';
import { auditReview } from '@/lib/labels';
import type { AuditSummary } from '@/types/audit';

interface Props {
    summary: AuditSummary;
    project: { id: number; is_published: boolean } | null;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    openWizard: [];
}>();

const page = usePage();
const isBpdPublisher = computed(() => (page.props.auth?.user?.role ?? page.props.demo?.role) === 'bpd');

const isAlreadyPublished = computed(
    () => props.summary.publish_block_reason === 'already_published' || Boolean(props.project?.is_published),
);

const disabledReason = computed<string | null>(() => {
    if (isAlreadyPublished.value || props.summary.can_publish) {
        return null;
    }
    const reason = props.summary.publish_block_reason;
    if (reason === 'has_yellow_rows') {
        return auditReview.stickyBar.blockNeedsCheck(props.summary.needs_check_count);
    }
    if (reason === 'unacknowledged_diff') {
        return auditReview.stickyBar.blockUnacknowledgedDiff;
    }
    if (reason === 'no_items') {
        return auditReview.stickyBar.blockNoItems;
    }
    if (reason === 'reading') {
        return auditReview.stickyBar.blockReading;
    }
    if (reason === 'read_failed') {
        return auditReview.stickyBar.blockReadFailed;
    }
    return auditReview.stickyBar.blockDefault;
});
</script>

<template>
    <StickyActionBar
        :summary-label="auditReview.stickyBar.summaryLabel"
        :summary-value="formatRupiah(summary.total_calculated_rp)"
        :summary-meta="`${formatNumber(summary.total_items)} baris`"
        :disabled-reason="disabledReason"
        :status-notice="
            isAlreadyPublished
                ? auditReview.stickyBar.publishedNotice
                : summary.can_publish
                  ? auditReview.stickyBar.readyNotice
                  : null
        "
        :status-tone="isAlreadyPublished ? 'positive' : 'neutral'"
    >
        <template #action>
            <Button v-if="isAlreadyPublished && project" variant="primary" :href="`/desa/projects/${project.id}`">
                {{ auditReview.stickyBar.manageAction }}
            </Button>

            <Button v-else type="button" variant="primary" :disabled="!summary.can_publish" @click="emit('openWizard')">
                {{ isBpdPublisher ? auditReview.stickyBar.publishBpdAction : auditReview.stickyBar.publishAction }}
            </Button>
        </template>
    </StickyActionBar>
</template>
