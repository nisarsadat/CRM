<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ user: Object, roles: Array, permissions: Array });
const { t } = useI18n();
const form = useForm({
    name: props.user?.name || '',
    email: props.user?.email || '',
    phone: props.user?.phone || '',
    password: '',
    password_confirmation: '',
    role_id: props.user?.role_id || props.roles[0]?.id || '',
    locale: props.user?.locale || 'en',
    is_active: props.user?.is_active ?? true,
    custom_permissions: props.user?.custom_permissions ?? false,
    permissions: props.user?.permissions || [],
});
const groups = computed(() => {
    const map = {};
    props.permissions.forEach((permission) => {
        map[permission.group] = map[permission.group] || [];
        map[permission.group].push(permission.slug);
    });
    return map;
});
function submit() {
    if (props.user) form.put(route('users.update', props.user.id));
    else form.post(route('users.store'));
}
</script>

<template>
    <Head :title="user ? t('users.edit') : t('users.new')" />
    <form class="ui-panel mx-auto max-w-3xl space-y-4 p-5" @submit.prevent="submit">
        <h1 class="ui-title">{{ user ? t('users.edit') : t('users.new') }}</h1>
        <div class="grid gap-3 md:grid-cols-2">
            <label class="text-sm">{{ t('fields.name') }}<input v-model="form.name" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.email') }}<input v-model="form.email" type="email" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.phone') }}<input v-model="form.phone" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.role') }}
                <select v-model="form.role_id" class="ui-control mt-1">
                    <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}</option>
                </select>
            </label>
            <label class="text-sm">{{ t('fields.password') }}<input v-model="form.password" type="password" :required="!user" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.password_confirmation') }}<input v-model="form.password_confirmation" type="password" :required="!user && !!form.password" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.locale') }}
                <select v-model="form.locale" class="ui-control mt-1">
                    <option value="en">{{ t('languages.en') }}</option>
                    <option value="fa">{{ t('languages.fa') }}</option>
                    <option value="ps">{{ t('languages.ps') }}</option>
                </select>
            </label>
        </div>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.is_active" type="checkbox" /> {{ t('status.active') }}</label>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.custom_permissions" type="checkbox" /> {{ t('users.custom_permissions') }}</label>
        <div v-if="form.custom_permissions" class="grid gap-4 md:grid-cols-2">
            <fieldset v-for="(slugs, group) in groups" :key="group" class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                <legend class="px-1 text-sm font-medium">{{ t('permissions.groups.' + group) }}</legend>
                <label v-for="slug in slugs" :key="slug" class="mt-1 flex items-center gap-2 text-sm">
                    <input v-model="form.permissions" type="checkbox" :value="slug" /> {{ t('permissions.' + slug) }}
                </label>
            </fieldset>
        </div>
        <p v-if="form.errors.password" class="text-sm text-red-600">{{ form.errors.password }}</p>
        <p v-if="form.errors.email" class="text-sm text-red-600">{{ form.errors.email }}</p>
        <button class="ui-btn ui-btn-primary" :disabled="form.processing">{{ t('actions.save') }}</button>
    </form>
</template>
