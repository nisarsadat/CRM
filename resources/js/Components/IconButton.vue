<script setup>
import Icon from '@/Components/Icon.vue';

defineOptions({ inheritAttrs: false });
defineProps({
    label: { type: String, required: true },
    name: { type: String, required: true },
    href: { type: String, default: '' },
});
</script>

<template>
    <Link v-if="href" v-bind="$attrs" :href="href" class="ui-icon-btn tip" :data-tip="label" :aria-label="label">
        <Icon :name="name" />
    </Link>
    <button v-else v-bind="$attrs" type="button" class="ui-icon-btn tip" :data-tip="label" :aria-label="label">
        <Icon :name="name" />
    </button>
</template>
