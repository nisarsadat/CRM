<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import IconButton from '@/Components/IconButton.vue';
import Modal from '@/Components/Modal.vue';
import { can, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ roles: Array, permissions: Array });
const { t } = useI18n();
const open = ref(false);
const editing = ref(null);
const form = useForm({ name: '', description: '', permissions: [] });
const groups = props.permissions.reduce((map, permission) => {
    map[permission.group] = map[permission.group] || [];
    map[permission.group].push(permission.slug);
    return map;
}, {});
function edit(role = null) {
    editing.value = role;
    form.name = role?.name || '';
    form.description = role?.description || '';
    form.permissions = role ? [...role.permissions] : [];
    open.value = true;
}
function save() {
    const options = { onSuccess: () => { open.value = false; } };
    if (editing.value) form.put(route('roles.update', editing.value.id), options);
    else form.post(route('roles.store'), options);
}
</script>

<template>
    <Head :title="t('nav.roles')" />
    <div class="mb-4 flex items-center justify-between">
        <h1 class="ui-title">{{ t('nav.roles') }}</h1>
        <button v-if="can('roles.manage')" class="ui-btn ui-btn-primary" type="button" @click="edit(null)"><Icon name="plus" /> {{ t('roles.new') }}</button>
    </div>
    <div class="grid gap-4 lg:grid-cols-2">
        <article v-for="role in roles" :key="role.id" class="ui-panel p-4">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-lg font-semibold">{{ role.name }}</h2>
                    <p class="ui-muted text-sm">{{ role.description }}</p>
                </div>
                <IconButton v-if="can('roles.manage')" name="edit" :label="t('actions.edit')" @click="edit(role)" />
            </div>
            <p class="mt-3 text-sm">{{ role.permissions.length }} {{ t('fields.permissions') }}</p>
        </article>
    </div>
    <Modal :show="open" :title="editing ? t('roles.edit') : t('roles.new')" @close="open = false">
        <form class="space-y-3" @submit.prevent="save">
            <input v-model="form.name" required :disabled="editing?.slug === 'administrator'" class="ui-control" :placeholder="t('fields.name')" />
            <textarea v-model="form.description" :disabled="editing?.slug === 'administrator'" class="ui-control" :placeholder="t('fields.description')" />
            <p v-if="editing?.slug === 'administrator'" class="ui-muted text-sm">{{ t('roles.admin_locked') }}</p>
            <div v-else class="grid gap-3 md:grid-cols-2">
                <fieldset v-for="(slugs, group) in groups" :key="group" class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                    <legend class="px-1 text-sm">{{ t('permissions.groups.' + group) }}</legend>
                    <label v-for="slug in slugs" :key="slug" class="mt-1 flex items-center gap-2 text-sm">
                        <input v-model="form.permissions" type="checkbox" :value="slug" /> {{ t('permissions.' + slug) }}
                    </label>
                </fieldset>
            </div>
            <button class="ui-btn ui-btn-primary" :disabled="form.processing">{{ t('actions.save') }}</button>
        </form>
    </Modal>
</template>
