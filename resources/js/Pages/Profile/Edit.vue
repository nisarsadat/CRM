<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { applyTheme, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const page = usePage();
const user = page.props.auth.user;
const { t } = useI18n();
const form = useForm({
    name: user.name,
    phone: user.phone || '',
    locale: user.locale,
    theme: user.theme || 'system',
    current_password: '',
    password: '',
    password_confirmation: '',
});
function submit() {
    form.put(route('profile.update'), {
        onSuccess: () => applyTheme(form.theme),
    });
}
</script>

<template>
    <Head :title="t('nav.profile')" />
    <form class="ui-panel mx-auto max-w-xl space-y-4 p-5" @submit.prevent="submit">
        <h1 class="ui-title">{{ t('nav.profile') }}</h1>
        <p class="ui-muted text-sm">{{ user.role }}</p>
        <label class="block text-sm">{{ t('fields.name') }}<input v-model="form.name" required class="ui-control mt-1" /></label>
        <label class="block text-sm">{{ t('fields.phone') }}<input v-model="form.phone" class="ui-control mt-1" /></label>
        <label class="block text-sm">{{ t('fields.locale') }}
            <select v-model="form.locale" class="ui-control mt-1">
                <option value="en">{{ t('languages.en') }}</option>
                <option value="fa">{{ t('languages.fa') }}</option>
                <option value="ps">{{ t('languages.ps') }}</option>
            </select>
        </label>
        <label class="block text-sm">{{ t('fields.theme') }}
            <select v-model="form.theme" class="ui-control mt-1">
                <option value="system">{{ t('theme.system') }}</option>
                <option value="light">{{ t('theme.light') }}</option>
                <option value="dark">{{ t('theme.dark') }}</option>
            </select>
        </label>
        <label class="block text-sm">{{ t('fields.current_password') }}<input v-model="form.current_password" type="password" class="ui-control mt-1" /></label>
        <label class="block text-sm">{{ t('fields.password') }}<input v-model="form.password" type="password" class="ui-control mt-1" /></label>
        <label class="block text-sm">{{ t('fields.password_confirmation') }}<input v-model="form.password_confirmation" type="password" class="ui-control mt-1" /></label>
        <p v-if="form.errors.password" class="text-sm text-red-600">{{ form.errors.password }}</p>
        <p v-if="form.errors.current_password" class="text-sm text-red-600">{{ form.errors.current_password }}</p>
        <button class="ui-btn ui-btn-primary" :disabled="form.processing">{{ t('actions.save') }}</button>
    </form>
</template>
