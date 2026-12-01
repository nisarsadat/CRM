<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ backups: Array, database: String });
const { t } = useI18n();
const selected = ref('');
const restore = useForm({ filename: '', confirm: '' });
function runRestore(name) {
    restore.filename = name;
    restore.post(route('backups.restore'));
}
</script>

<template>
    <Head :title="t('nav.backups')" />
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h1 class="ui-title">{{ t('nav.backups') }}</h1>
            <p class="ui-muted text-sm">{{ t('backups.help') }}</p>
        </div>
        <button class="ui-btn ui-btn-primary" type="button" @click="router.post(route('backups.store'))">{{ t('backups.create') }}</button>
    </div>
    <div v-if="backups.length" class="space-y-3">
        <article v-for="file in backups" :key="file.name" class="ui-panel p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-medium">{{ file.name }}</p>
                    <p class="ui-muted text-xs">{{ file.created_at }} · {{ Math.ceil(file.size / 1024) }} KB</p>
                </div>
                <div class="flex gap-2 text-sm">
                    <a class="ui-icon-btn tip" :href="route('backups.download', { filename: file.name })" :data-tip="t('actions.download')" :aria-label="t('actions.download')"><Icon name="download" /></a>
                    <button class="ui-btn" type="button" @click="selected = selected === file.name ? '' : file.name">{{ t('backups.restore') }}</button>
                    <button class="ui-icon-btn tip text-red-700" type="button" :data-tip="t('actions.delete')" :aria-label="t('actions.delete')" @click="router.delete(route('backups.destroy', { filename: file.name }))"><Icon name="trash" /></button>
                </div>
            </div>
            <form v-if="selected === file.name" class="mt-3 flex flex-wrap items-end gap-2" @submit.prevent="runRestore(file.name)">
                <label class="text-sm">{{ t('backups.confirm_label', { database }) }}
                    <input v-model="restore.confirm" required class="ui-control mt-1" />
                </label>
                <button class="ui-btn">{{ t('actions.confirm') }}</button>
                <p v-if="restore.errors.confirm" class="text-sm text-red-600">{{ restore.errors.confirm }}</p>
            </form>
        </article>
    </div>
    <EmptyState v-else :title="t('states.empty')" />
</template>
