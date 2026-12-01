<script setup>
import { useI18n } from '@/composables/useCrm';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    columns: { type: Array, required: true },
    modelValue: { type: Array, required: true },
});
const emit = defineEmits(['update:modelValue']);
const { t } = useI18n();

function toggle(key) {
    const selected = props.modelValue.includes(key)
        ? props.modelValue.filter((item) => item !== key)
        : [...props.modelValue, key];
    if (selected.length) emit('update:modelValue', selected);
}
</script>

<template>
    <details class="relative text-sm">
        <summary class="ui-icon-btn tip list-none" :data-tip="t('actions.columns')" :aria-label="t('actions.columns')">
            <Icon name="columns" />
        </summary>
        <div class="ui-panel absolute end-0 z-20 mt-1 min-w-44 p-2">
            <label v-for="column in columns" :key="column" class="flex items-center gap-2 rounded-md px-2 py-1 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-900">
                <input type="checkbox" :checked="modelValue.includes(column)" @change="toggle(column)" />
                {{ t('fields.' + column) }}
            </label>
        </div>
    </details>
</template>
