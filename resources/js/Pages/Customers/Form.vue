<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ customer: Object });
const { t } = useI18n();
const form = useForm({
    type: props.customer?.type || 'individual',
    full_name: props.customer?.full_name || '',
    company_name: props.customer?.company_name || '',
    phone: props.customer?.phone || '',
    whatsapp: props.customer?.whatsapp || '',
    email: props.customer?.email || '',
    country: props.customer?.country || '',
    city: props.customer?.city || '',
    address: props.customer?.address || '',
    registered_at: props.customer?.registered_at || new Date().toISOString().slice(0, 10),
    notes: props.customer?.notes || '',
    photo: null,
});
function submit() {
    const options = { forceFormData: true };
    if (props.customer) form.put(route('customers.update', props.customer.id), options);
    else form.post(route('customers.store'), options);
}
const fields = ['full_name', 'company_name', 'phone', 'whatsapp', 'email', 'country', 'city'];
</script>

<template>
    <Head :title="customer ? t('customers.edit') : t('customers.new')" />
    <form class="ui-panel mx-auto max-w-3xl space-y-4 p-5" @submit.prevent="submit">
        <h1 class="ui-title">{{ customer ? t('customers.edit') : t('customers.new') }}</h1>
        <label class="block text-sm">{{ t('fields.type') }}
            <select v-model="form.type" class="ui-control mt-1">
                <option value="individual">{{ t('customers.individual') }}</option>
                <option value="corporate">{{ t('customers.corporate') }}</option>
            </select>
        </label>
        <label v-for="field in fields" :key="field" class="block text-sm">{{ t('fields.' + field) }}
            <input v-model="form[field]" class="ui-control mt-1" :type="field === 'email' ? 'email' : 'text'" />
            <span v-if="form.errors[field]" class="text-red-600">{{ form.errors[field] }}</span>
        </label>
        <label class="block text-sm">{{ t('fields.address') }}<textarea v-model="form.address" class="ui-control mt-1" /></label>
        <label class="block text-sm">{{ t('fields.registered_at') }}<input v-model="form.registered_at" type="date" class="ui-control mt-1" /></label>
        <label class="block text-sm">{{ t('fields.notes') }}<textarea v-model="form.notes" class="ui-control mt-1" /></label>
        <label class="block text-sm">{{ t('fields.photo') }}<input type="file" accept="image/*" class="mt-1 block" @change="form.photo = $event.target.files[0]" /></label>
        <button class="ui-btn ui-btn-primary" :disabled="form.processing">{{ t('actions.save') }}</button>
    </form>
</template>
