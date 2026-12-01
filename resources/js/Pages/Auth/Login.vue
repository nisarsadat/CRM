<script setup>
import { useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: GuestLayout });
defineProps({ errors: Object });
const { t } = useI18n();
const form = useForm({ email: '', password: '', remember: false });
function submit() { form.post(route('login')); }
</script>

<template>
    <Head :title="t('auth.login')" />
    <form class="space-y-4" @submit.prevent="submit">
        <h1 class="text-xl font-semibold">{{ t('auth.login') }}</h1>
        <label class="block text-sm">
            {{ t('fields.email') }}
            <input v-model="form.email" type="email" required class="ui-control mt-1" />
            <span v-if="form.errors.email" class="text-red-600">{{ form.errors.email }}</span>
        </label>
        <label class="block text-sm">
            {{ t('fields.password') }}
            <input v-model="form.password" type="password" required class="ui-control mt-1" />
        </label>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.remember" type="checkbox" /> {{ t('auth.remember') }}</label>
        <button class="ui-btn ui-btn-primary w-full" :disabled="form.processing">{{ t('auth.login') }}</button>
        <Link :href="route('password.request')" class="block text-center text-sm">{{ t('auth.forgot') }}</Link>
    </form>
</template>
