<script setup>
import { computed } from 'vue';
import { useI18n } from '@/composables/useCrm';

const props = defineProps({
    status: { type: String, default: '' },
});
const { t } = useI18n();
const tone = computed(() => {
    const value = props.status;
    if (['active', 'paid', 'successful', 'completed'].includes(value)) return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (['expired', 'overdue', 'cancelled', 'voided', 'failed'].includes(value)) return 'bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300';
    if (['expiring_soon', 'partial', 'partially_paid', 'early'].includes(value)) return 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
    return 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300';
});
</script>

<template>
    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[11px] font-medium" :class="tone">
        {{ t('status.' + status) }}
    </span>
</template>
