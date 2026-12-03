<script setup lang="ts">
// Table: data table. docs/DESIGN.md §6. No shadow, rounded-lg border border-stroke.
// Header: bg-surface-subtle text-sm font-medium text-content-secondary.
// Rows: h-12, divided by border-stroke, hover bg-surface-muted. Numbers: right-aligned tabular-nums.
// Highlight: give a <tr> the attribute data-highlight="true" to get bg-warning-subtle ("Perlu dicek" rows).
// Cells: use <td class="px-4"> (add `tabular-nums text-right` for numbers).
// stackOnMobile: below sm each row becomes a card; give every <td> a data-label="Nama kolom".
// Last column for actions: icon button with aria-label="Aksi lainnya".

interface Column {
    key: string;
    label: string;
    // 'right' aligns header right (numbers)
    align?: 'left' | 'right';
}

interface Props {
    columns: Column[];
    // Caption for accessibility (visually hidden unless `showCaption` is true)
    caption: string;
    showCaption?: boolean;
    stackOnMobile?: boolean;
}

withDefaults(defineProps<Props>(), {
    showCaption: false,
    stackOnMobile: false,
});
</script>

<template>
    <div class="overflow-x-auto rounded-lg border border-stroke bg-surface">
        <table
            :class="[
                'w-full text-sm text-content',
                '[&_tbody_tr]:h-12 [&_tbody_tr]:transition-colors [&_tbody_tr:hover]:bg-surface-muted',
                '[&_tbody_tr[data-highlight=true]]:bg-warning-subtle',
                stackOnMobile &&
                    'max-sm:[&_tbody]:block max-sm:[&_tbody_td]:flex max-sm:[&_tbody_td]:justify-between max-sm:[&_tbody_td]:gap-4 max-sm:[&_tbody_td]:py-1 max-sm:[&_tbody_td]:before:font-medium max-sm:[&_tbody_td]:before:text-content-secondary max-sm:[&_tbody_td]:before:content-[attr(data-label)] max-sm:[&_tbody_tr]:block max-sm:[&_tbody_tr]:h-auto max-sm:[&_tbody_tr]:py-2 max-sm:[&_thead]:sr-only',
            ]"
        >
            <caption :class="showCaption ? 'mb-2 text-left text-sm font-semibold text-content' : 'sr-only'">
                {{
                    caption
                }}
            </caption>
            <thead>
                <tr class="bg-surface-subtle">
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        scope="col"
                        :class="[
                            'px-4 py-3 text-sm font-medium text-content-secondary',
                            col.align === 'right' ? 'text-right' : 'text-left',
                        ]"
                    >
                        {{ col.label }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stroke">
                <slot />
            </tbody>
            <tfoot v-if="$slots.foot">
                <slot name="foot" />
            </tfoot>
        </table>
    </div>
</template>
