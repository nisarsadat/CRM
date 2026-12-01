<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
defineProps({ payment: Object });
const { t } = useI18n();
const confirm = ref(false);
const form = useForm({ reason: '' });
</script>

<template>
    <Head :title="payment.receipt_number" />
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="ui-title">{{ payment.receipt_number }}</h1>
            <StatusBadge :status="payment.status" />
        </div>
        <div class="flex gap-2">
            <a class="ui-icon-btn tip" :href="route('payments.print', payment.id)" target="_blank" :data-tip="t('actions.print')" :aria-label="t('actions.print')"><Icon name="print" /></a>
            <a class="ui-icon-btn tip" :href="route('payments.pdf', payment.id)" :data-tip="t('actions.pdf')" :aria-label="t('actions.pdf')"><Icon name="download" /></a>
            <button v-if="payment.status === 'completed' && can('payments.void')" class="ui-btn ui-btn-danger" type="button" @click="confirm = !confirm">{{ t('payments.void') }}</button>
        </div>
    </div>
    <section class="ui-panel max-w-xl p-5 text-sm">
        <p>{{ t('fields.customer') }}: <Link :href="route('customers.show', payment.customer_id)" class="font-medium">{{ payment.customer }}</Link></p>
        <p>{{ t('fields.invoice') }}: <Link :href="route('invoices.show', payment.invoice_id)" class="font-medium">{{ payment.invoice_number }}</Link></p>
        <p>{{ t('fields.amount') }}: {{ money(payment.amount) }}</p>
        <p>{{ t('fields.method') }}: {{ payment.method }}</p>
        <p>{{ t('fields.date') }}: {{ payment.payment_date }}</p>
        <p>{{ t('fields.reference') }}: {{ payment.reference_number || '—' }}</p>
        <p>{{ t('payments.received_by') }}: {{ payment.receiver }}</p>
        <p>{{ t('fields.notes') }}: {{ payment.notes || '—' }}</p>
        <p v-if="payment.void_reason">{{ t('fields.reason') }}: {{ payment.void_reason }}</p>
    </section>
    <form v-if="confirm" class="ui-panel mt-4 max-w-xl border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950" @submit.prevent="form.post(route('payments.void', payment.id))">
        <p class="mb-2 text-sm">{{ t('payments.confirm_void') }}</p>
        <input v-model="form.reason" required class="ui-control" :placeholder="t('fields.reason')" />
        <button class="ui-btn ui-btn-danger mt-2">{{ t('actions.confirm') }}</button>
    </form>
</template>
