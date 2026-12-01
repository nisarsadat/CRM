<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ methods: Array, invoice: Object });
const { t } = useI18n();
const options = ref(props.invoice ? [props.invoice] : []);
const selected = ref(props.invoice || null);
const form = useForm({
    invoice_id: props.invoice?.id || '',
    payment_method_id: props.methods[0]?.id || '',
    payment_date: new Date().toISOString().slice(0, 10),
    amount: props.invoice?.balance || '',
    reference_number: '',
    notes: '',
    idempotency_key: crypto.randomUUID(),
});
let timer;
function search(event) {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        const response = await fetch(`${route('invoices.options')}?q=${encodeURIComponent(event.target.value)}`, { headers: { Accept: 'application/json' } });
        options.value = await response.json();
    }, 200);
}
function choose() {
    selected.value = options.value.find((option) => option.id === Number(form.invoice_id)) || null;
    if (selected.value && !form.amount) form.amount = selected.value.balance;
}
</script>

<template>
    <Head :title="t('payments.record')" />
    <form class="ui-panel mx-auto max-w-xl space-y-4 p-5" @submit.prevent="form.post(route('payments.store'))">
        <h1 class="ui-title">{{ t('payments.record') }}</h1>
        <label class="block text-sm">{{ t('fields.invoice') }}
            <input class="ui-control mt-1" :placeholder="t('actions.search')" @input="search" />
            <select v-model="form.invoice_id" required class="ui-control mt-2" @change="choose">
                <option value="">{{ t('actions.select') }}</option>
                <option v-for="option in options" :key="option.id" :value="option.id">{{ option.label }}</option>
            </select>
            <span v-if="selected" class="ui-muted mt-1 block text-sm">{{ t('fields.balance') }}: {{ money(selected.balance) }}</span>
            <span v-if="form.errors.invoice_id" class="text-red-600">{{ form.errors.invoice_id }}</span>
        </label>
        <label class="block text-sm">{{ t('fields.method') }}
            <select v-model="form.payment_method_id" required class="ui-control mt-1">
                <option v-for="method in methods" :key="method.id" :value="method.id">{{ method.name }}</option>
            </select>
        </label>
        <label class="block text-sm">{{ t('fields.date') }}<input v-model="form.payment_date" type="date" required class="ui-control mt-1" /></label>
        <label class="block text-sm">{{ t('fields.amount') }}
            <input v-model="form.amount" type="number" min="0.01" step="0.01" required class="ui-control mt-1" />
            <span v-if="form.errors.amount" class="text-red-600">{{ form.errors.amount }}</span>
        </label>
        <label class="block text-sm">{{ t('fields.reference') }}
            <input v-model="form.reference_number" class="ui-control mt-1" />
            <span v-if="form.errors.reference_number" class="text-red-600">{{ form.errors.reference_number }}</span>
        </label>
        <textarea v-model="form.notes" class="ui-control" :placeholder="t('fields.notes')" />
        <button class="ui-btn ui-btn-primary" :disabled="form.processing">{{ t('actions.save') }}</button>
    </form>
</template>
