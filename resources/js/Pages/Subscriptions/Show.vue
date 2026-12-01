<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ subscription: Object, plans: Array, history: Array, renewals: Array, invoices: Array });
const { t } = useI18n();
const showRenew = ref(false);
const showCancel = ref(false);
const renew = useForm({
    plan_id: props.subscription.plan_id,
    billing_cycle: props.subscription.billing_cycle,
    renewal_mode: 'from_expiration',
    start_date: props.subscription.end_date,
    price: '',
    discount: 0,
    notes: '',
    generate_invoice: true,
});
const cancel = useForm({ reason: '' });
const access = useForm({ enabled: props.subscription.software_access_enabled });
</script>

<template>
    <Head :title="subscription.customer" />
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="ui-muted text-sm">{{ subscription.customer }}</p>
            <h1 class="ui-title">{{ subscription.plan }}</h1>
            <StatusBadge :status="subscription.status" />
        </div>
        <div class="flex flex-wrap gap-2">
            <button v-if="can('subscriptions.renew') && !subscription.cancelled_at" class="ui-btn ui-btn-primary" type="button" @click="showRenew = !showRenew">{{ t('subscriptions.renew') }}</button>
            <button v-if="can('subscriptions.cancel') && !subscription.cancelled_at" class="ui-btn ui-btn-danger" type="button" @click="showCancel = !showCancel">{{ t('actions.cancel') }}</button>
        </div>
    </div>
    <div class="grid gap-4 md:grid-cols-4">
        <article class="ui-panel p-4"><p class="ui-muted text-xs">{{ t('fields.dates') }}</p><p>{{ subscription.start_date }} – {{ subscription.end_date }}</p></article>
        <article class="ui-panel p-4"><p class="ui-muted text-xs">{{ t('fields.remaining') }}</p><p class="ui-title">{{ subscription.remaining_days }}</p></article>
        <article class="ui-panel p-4"><p class="ui-muted text-xs">{{ t('fields.total') }}</p><p>{{ money(subscription.total) }}</p><p class="text-xs">{{ t('fields.discount') }} {{ money(subscription.discount) }}</p></article>
        <article class="ui-panel p-4">
            <p class="ui-muted text-xs">{{ t('subscriptions.access') }}</p>
            <p class="font-medium">{{ subscription.software_access_enabled ? t('subscriptions.access_on') : t('subscriptions.access_off') }}</p>
            <button v-if="can('subscriptions.update')" class="mt-2 text-sm font-medium" type="button" @click="access.enabled = !subscription.software_access_enabled; access.post(route('subscriptions.access', subscription.id))">{{ t('actions.toggle') }}</button>
        </article>
    </div>
    <form v-if="showRenew" class="ui-panel mt-4 grid gap-3 p-4 md:grid-cols-3" @submit.prevent="renew.post(route('subscriptions.change', subscription.id))">
        <select v-model="renew.plan_id" class="ui-control"><option v-for="plan in plans" :key="plan.id" :value="plan.id">{{ plan.name }}</option></select>
        <select v-model="renew.billing_cycle" class="ui-control"><option v-for="cycle in ['monthly','quarterly','yearly']" :key="cycle" :value="cycle">{{ t('subscriptions.cycles.' + cycle) }}</option></select>
        <select v-model="renew.renewal_mode" class="ui-control">
            <option value="from_expiration">{{ t('subscriptions.from_expiration') }}</option>
            <option value="custom">{{ t('subscriptions.custom_start') }}</option>
        </select>
        <input v-if="renew.renewal_mode === 'custom'" v-model="renew.start_date" type="date" class="ui-control" />
        <input v-model="renew.price" type="number" min="0" step="0.01" class="ui-control" :placeholder="t('fields.price')" />
        <input v-model="renew.discount" type="number" min="0" step="0.01" class="ui-control" :placeholder="t('fields.discount')" />
        <p v-if="renew.errors.start_date" class="text-sm text-red-600 md:col-span-3">{{ renew.errors.start_date }}</p>
        <button class="ui-btn ui-btn-primary md:col-span-3">{{ t('actions.save') }}</button>
    </form>
    <form v-if="showCancel" class="ui-panel mt-4 border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950" @submit.prevent="cancel.post(route('subscriptions.cancel', subscription.id))">
        <p class="mb-2 text-sm">{{ t('subscriptions.confirm_cancel') }}</p>
        <input v-model="cancel.reason" required class="ui-control" :placeholder="t('fields.reason')" />
        <button class="ui-btn ui-btn-danger mt-2">{{ t('actions.confirm') }}</button>
    </form>
    <section class="mt-6">
        <h2 class="mb-2 font-medium">{{ t('subscriptions.timeline') }}</h2>
        <ol class="space-y-3 border-s ps-4">
            <li v-for="item in history" :key="item.id">
                <p class="font-medium">{{ item.plan }} · {{ t('subscriptions.change_types.' + item.change_type) }}</p>
                <p class="ui-muted text-sm">{{ item.start_date }} – {{ item.end_date }} <span v-if="item.original_end_date">({{ item.original_end_date }})</span></p>
            </li>
        </ol>
    </section>
    <section class="mt-6">
        <h2 class="mb-2 font-medium">{{ t('nav.invoices') }}</h2>
        <Link v-for="invoice in invoices" :key="invoice.id" :href="route('invoices.show', invoice.id)" class="flex justify-between border-t py-2 text-sm">
            <span>{{ invoice.invoice_number }}</span><span>{{ money(invoice.balance) }}</span>
        </Link>
    </section>
</template>
