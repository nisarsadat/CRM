<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>

<template>
    <div class="px-6 py-14 text-center">
        <p class="text-sm font-medium">{{ title }}</p>
        <p v-if="description" class="ui-muted mt-1 text-sm">{{ description }}</p>
    </div>
</template>
