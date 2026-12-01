<script setup>
import Icon from '@/Components/Icon.vue';

defineProps({
    show: Boolean,
    title: String,
});
defineEmits(['close']);
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center">
        <div class="absolute inset-0 bg-zinc-950/40" @click="$emit('close')" />
        <div class="ui-panel relative z-10 max-h-[90vh] w-full max-w-2xl overflow-y-auto p-5" role="dialog" :aria-label="title">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold">{{ title }}</h2>
                <button class="ui-icon-btn" type="button" aria-label="Close" @click="$emit('close')">
                    <Icon name="close" />
                </button>
            </div>
            <slot />
        </div>
    </div>
</template>
