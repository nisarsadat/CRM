<script setup>
import Icon from '@/Components/Icon.vue';
import { useI18n } from '@/composables/useCrm';

const { t } = useI18n();
</script>

<template>
    <details class="relative">
        <summary class="ui-icon-btn tip list-none" :data-tip="t('actions.filter')" :aria-label="t('actions.filter')">
            <Icon name="filter" />
        </summary>
        <div class="ui-panel absolute end-0 z-20 mt-1 w-72 space-y-2 p-3">
            <slot />
        </div>
    </details>
</template>
