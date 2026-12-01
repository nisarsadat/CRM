<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ plans: Array });
const { t } = useI18n();
const options = ref([]);
const preview = ref(null);
const form = useForm({
    customer_id: '', plan_id: props.plans[0]?.id || '', billing_cycle: 'monthly', start_date: new Date().toISOString().slice(0, 10),
    price: '', discount: 0, notes: '', generate_invoice: true, invoice_as_draft: false,
});
let timer;
async function searchCustomers(event) {
    const q = event.target.value;
    clearTimeout(timer);
    timer = setTimeout(async () => {
        const response = await fetch(`${route('customers.options')}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
        options.value = await response.json();
    }, 200);
}
async function loadPreview() {
    if (!form.plan_id || !form.start_date) return;
    const response = await fetch(route('subscriptions.preview'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify({ plan_id: form.plan_id, billing_cycle: form.billing_cycle, start_date: form.start_date, price: form.price, discount: form.discount }),
    });
    if (response.ok) preview.value = await response.json();
}
watch(() => [form.plan_id, form.billing_cycle, form.start_date, form.price, form.discount], loadPreview);
function useListPrice() {
    form.price = props.plans.find((plan) => Number(plan.id) === Number(form.plan_id))?.prices?.[form.billing_cycle] || '';
}
</script>

<template>
    <Head :title="t('subscriptions.new')" />
    <form class="ui-panel mx-auto grid max-w-3xl gap-4 p-5" @submit.prevent="form.post(route('subscriptions.store'))">
        <h1 class="ui-title">{{ t('subscriptions.new') }}</h1>
        <label class="text-sm">{{ t('fields.customer') }}
            <input class="ui-control mt-1" :placeholder="t('actions.search')" @input="searchCustomers" />
            <select v-model="form.customer_id" required class="ui-control mt-2">
                <option value="">{{ t('actions.select') }}</option>
                <option v-for="option in options" :key="option.id" :value="option.id">{{ option.label }}</option>
            </select>
        </label>
        <div class="grid gap-3 md:grid-cols-2">
            <label class="text-sm">{{ t('fields.plan') }}
                <select v-model="form.plan_id" class="ui-control mt-1" @change="useListPrice">
                    <option v-for="plan in plans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
                </select>
            </label>
            <label class="text-sm">{{ t('fields.cycle') }}
                <select v-model="form.billing_cycle" class="ui-control mt-1" @change="useListPrice">
                    <option v-for="cycle in ['monthly', 'quarterly', 'yearly']" :key="cycle" :value="cycle">{{ t('subscriptions.cycles.' + cycle) }}</option>
                </select>
            </label>
            <label class="text-sm">{{ t('fields.start_date') }}<input v-model="form.start_date" type="date" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.price') }}<input v-model="form.price" type="number" min="0" step="0.01" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.discount') }}<input v-model="form.discount" type="number" min="0" step="0.01" class="ui-control mt-1" /></label>
        </div>
        <div v-if="preview" class="rounded-md bg-zinc-100 p-3 text-sm dark:bg-zinc-900">
            {{ t('fields.end_date') }}: {{ preview.end_date }} · {{ t('fields.total') }}: {{ money(preview.total) }} · {{ t('fields.remaining') }}: {{ preview.remaining_days }}
        </div>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.generate_invoice" type="checkbox" /> {{ t('subscriptions.generate_invoice') }}</label>
        <textarea v-model="form.notes" class="ui-control" :placeholder="t('fields.notes')" />
        <p v-if="form.errors.start_date" class="text-sm text-red-600">{{ form.errors.start_date }}</p>
        <button class="ui-btn ui-btn-primary" :disabled="form.processing">{{ t('actions.save') }}</button>
    </form>
</template>
