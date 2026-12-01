<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ invoice: Object });
const { t } = useI18n();
const options = ref(props.invoice ? [{ id: props.invoice.customer_id, label: props.invoice.customer }] : []);
const today = new Date().toISOString().slice(0, 10);
const form = useForm({
    customer_id: props.invoice?.customer_id || '',
    invoice_date: props.invoice?.invoice_date || today,
    due_date: props.invoice?.due_date || today,
    discount: props.invoice?.discount || 0,
    notes: props.invoice?.notes || '',
    action: 'draft',
    items: props.invoice?.items?.map((item) => ({
        description: item.raw_description || item.description,
        quantity: item.quantity,
        unit_price: item.unit_price,
        line_discount: item.line_discount,
    })) || [{ description: '', quantity: 1, unit_price: '', line_discount: 0 }],
    installments_count: '',
    installment_first_due: '',
    installment_frequency: 'monthly',
});
let timer;
function search(event) {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        const response = await fetch(`${route('customers.options')}?q=${encodeURIComponent(event.target.value)}`, { headers: { Accept: 'application/json' } });
        options.value = await response.json();
    }, 200);
}
function submit(action) {
    form.action = action;
    if (props.invoice) form.put(route('invoices.update', props.invoice.id));
    else form.post(route('invoices.store'));
}
</script>

<template>
    <Head :title="invoice ? t('invoices.edit') : t('invoices.new')" />
    <form class="ui-panel mx-auto max-w-4xl space-y-4 p-5" @submit.prevent="submit('draft')">
        <h1 class="ui-title">{{ invoice ? t('invoices.edit') : t('invoices.new') }}</h1>
        <label class="block text-sm">{{ t('fields.customer') }}
            <input class="ui-control mt-1" :placeholder="t('actions.search')" @input="search" />
            <select v-model="form.customer_id" required class="ui-control mt-2">
                <option value="">{{ t('actions.select') }}</option>
                <option v-for="option in options" :key="option.id" :value="option.id">{{ option.label }}</option>
            </select>
            <span v-if="form.errors.customer_id" class="text-red-600">{{ form.errors.customer_id }}</span>
        </label>
        <div class="grid gap-3 md:grid-cols-3">
            <label class="text-sm">{{ t('fields.invoice_date') }}<input v-model="form.invoice_date" type="date" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.due_date') }}<input v-model="form.due_date" type="date" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.discount') }}<input v-model="form.discount" type="number" min="0" step="0.01" class="ui-control mt-1" /></label>
        </div>
        <div v-for="(item, index) in form.items" :key="index" class="grid gap-2 md:grid-cols-5">
            <input v-model="item.description" required class="ui-control md:col-span-2" :placeholder="t('fields.description')" />
            <input v-model="item.quantity" type="number" min="0.01" step="0.01" required class="ui-control" :placeholder="t('fields.quantity')" />
            <input v-model="item.unit_price" type="number" min="0" step="0.01" required class="ui-control" :placeholder="t('fields.unit_price')" />
            <input v-model="item.line_discount" type="number" min="0" step="0.01" class="ui-control" :placeholder="t('fields.line_discount')" />
        </div>
        <button class="text-sm font-medium" type="button" @click="form.items.push({ description: '', quantity: 1, unit_price: '', line_discount: 0 })">{{ t('actions.add') }}</button>
        <div class="grid gap-3 md:grid-cols-3">
            <label class="text-sm">{{ t('invoices.installment_count') }}<input v-model="form.installments_count" type="number" min="2" max="36" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('invoices.first_due') }}<input v-model="form.installment_first_due" type="date" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.frequency') }}
                <select v-model="form.installment_frequency" class="ui-control mt-1">
                    <option value="monthly">{{ t('subscriptions.cycles.monthly') }}</option>
                    <option value="weekly">{{ t('invoices.weekly') }}</option>
                </select>
            </label>
        </div>
        <textarea v-model="form.notes" class="ui-control" :placeholder="t('fields.notes')" />
        <div class="flex gap-2">
            <button class="ui-btn" type="submit" :disabled="form.processing">{{ t('actions.save_draft') }}</button>
            <button class="ui-btn ui-btn-primary" type="button" :disabled="form.processing" @click="submit('issue')">{{ t('actions.issue') }}</button>
        </div>
    </form>
</template>
