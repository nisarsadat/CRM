<script setup>
import { usePage } from '@inertiajs/vue3';
import { onMounted, watch } from 'vue';
import { applyTheme, syncDocument, useI18n, visitLocale } from '@/composables/useCrm';

const page = usePage();
const { t, locale, dir } = useI18n();
watch([locale, dir], () => syncDocument(locale.value, dir.value), { immediate: true });
onMounted(() => applyTheme(localStorage.getItem('crm-theme') || 'system'));
</script>

<template>
    <div class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <p class="text-lg font-semibold tracking-tight">{{ page.props.company.name }}</p>
                <p class="ui-muted mt-1 text-sm">{{ t('auth.subtitle') }}</p>
            </div>
            <div class="ui-panel p-5">
                <slot />
            </div>
            <div class="mt-4 flex justify-center gap-1 text-sm">
                <button v-for="item in ['en', 'fa', 'ps']" :key="item" type="button" class="rounded-md px-2 py-1" :class="locale === item ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'ui-muted'" @click="visitLocale(item)">
                    {{ t('languages.' + item) }}
                </button>
            </div>
        </div>
    </div>
</template>
