<script setup>
import { router } from '@inertiajs/vue3';

defineProps({
    paginator: { type: Object, required: true },
});

function open(url) {
    if (url) router.visit(url, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div v-if="paginator.last_page > 1" class="mt-3 flex flex-wrap items-center justify-between gap-3 text-xs text-zinc-500">
        <p>{{ paginator.from }}–{{ paginator.to }} / {{ paginator.total }}</p>
        <div class="flex flex-wrap gap-1">
            <button
                v-for="link in paginator.links"
                :key="link.label + String(link.url)"
                type="button"
                class="ui-btn h-8 px-2.5"
                :class="link.active ? 'ui-btn-primary' : ''"
                :disabled="!link.url"
                @click="open(link.url)"
            >
                {{ link.label }}
            </button>
        </div>
    </div>
</template>
