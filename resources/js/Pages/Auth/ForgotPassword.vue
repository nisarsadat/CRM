<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: GuestLayout });
const { t } = useI18n();
const form = useForm({ email: '' });
</script>

<template>
    <Head :title="t('auth.forgot')" />
    <form class="space-y-4" @submit.prevent="form.post(route('password.email'))">
        <h1 class="text-xl font-semibold">{{ t('auth.forgot') }}</h1>
        <p class="ui-muted text-sm">{{ t('auth.reset_help') }}</p>
        <input v-model="form.email" type="email" required class="ui-control" />
        <button class="ui-btn ui-btn-primary w-full" :disabled="form.processing">{{ t('auth.send_reset') }}</button>
        <Link :href="route('login')" class="block text-center text-sm">{{ t('auth.back_login') }}</Link>
    </form>
</template>
