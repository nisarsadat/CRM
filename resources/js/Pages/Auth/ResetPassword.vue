<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: GuestLayout });
const props = defineProps({ token: String, email: String });
const { t } = useI18n();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
</script>

<template>
    <Head :title="t('auth.reset')" />
    <form class="space-y-4" @submit.prevent="form.post(route('password.update'))">
        <h1 class="text-xl font-semibold">{{ t('auth.reset') }}</h1>
        <input v-model="form.email" type="email" required class="ui-control" />
        <input v-model="form.password" type="password" required class="ui-control" />
        <input v-model="form.password_confirmation" type="password" required class="ui-control" />
        <p v-if="form.errors.email" class="text-sm text-red-600">{{ form.errors.email }}</p>
        <p v-if="form.errors.password" class="text-sm text-red-600">{{ form.errors.password }}</p>
        <button class="ui-btn ui-btn-primary w-full">{{ t('auth.reset') }}</button>
    </form>
</template>
