<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import IconButton from '@/Components/IconButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ invoice: Object });
const { t } = useI18n();
const showCancel = ref(false);
const showCredit = ref(false);
const showSchedule = ref(false);
const cancel = useForm({ reason: '' });
const credit = useForm({ amount: '', reason: '' });
const schedule = useForm({ count: 3, first_due: props.invoice.due_date, frequency: 'monthly' });
</script>

<template>
    <Head :title="invoice.invoice_number" />
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="ui-muted text-sm">{{ invoice.customer }}</p>
            <h1 class="ui-title">{{ invoice.invoice_number }}</h1>
            <StatusBadge :status="invoice.status" />
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="ui-icon-btn tip" :href="route('invoices.print', invoice.id)" target="_blank" :data-tip="t('actions.print')" :aria-label="t('actions.print')"><Icon name="print" /></a>
            <a class="ui-icon-btn tip" :href="route('invoices.pdf', invoice.id)" :data-tip="t('actions.pdf')" :aria-label="t('actions.pdf')"><Icon name="download" /></a>
            <IconButton v-if="invoice.editable && can('invoices.update')" :href="route('invoices.edit', invoice.id)" name="edit" :label="t('actions.edit')" />
            <button v-if="invoice.status === 'draft' && can('invoices.issue')" class="ui-btn ui-btn-primary" type="button" @click="router.post(route('invoices.issue', invoice.id))">{{ t('actions.issue') }}</button>
            <Link v-if="Number(invoice.balance) > 0 && invoice.status !== 'draft' && invoice.status !== 'cancelled' && can('payments.create')" :href="route('payments.create', { invoice_id: invoice.id })" class="ui-btn ui-btn-primary">{{ t('payments.record') }}</Link>
        </div>
    </div>
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="ui-panel p-4 lg:col-span-2">
            <table class="ui-table">
                <thead><tr class="text-start text-zinc-500"><th class="py-2">{{ t('fields.description') }}</th><th>{{ t('fields.quantity') }}</th><th>{{ t('fields.unit_price') }}</th><th>{{ t('fields.total') }}</th></tr></thead>
                <tbody>
                    <tr v-for="item in invoice.items" :key="item.id" >
                        <td class="py-2">{{ item.description }}<br><span v-if="item.period_start" class="ui-muted text-xs">{{ item.period_start }} – {{ item.period_end }}</span></td>
                        <td>{{ item.quantity }}</td>
                        <td>{{ money(item.unit_price) }}</td>
                        <td>{{ money(item.line_total) }}</td>
                    </tr>
                </tbody>
            </table>
            <dl class="mt-4 space-y-1 text-sm">
                <div class="flex justify-between"><dt>{{ t('fields.subtotal') }}</dt><dd>{{ money(invoice.subtotal) }}</dd></div>
                <div class="flex justify-between"><dt>{{ t('fields.discount') }}</dt><dd>{{ money(invoice.discount) }}</dd></div>
                <div class="flex justify-between"><dt>{{ t('invoices.credits') }}</dt><dd>{{ money(invoice.adjustment_total) }}</dd></div>
                <div class="flex justify-between font-semibold"><dt>{{ t('fields.total') }}</dt><dd>{{ money(invoice.total) }}</dd></div>
                <div class="flex justify-between"><dt>{{ t('fields.paid') }}</dt><dd>{{ money(invoice.paid_amount) }}</dd></div>
                <div class="flex justify-between"><dt>{{ t('fields.balance') }}</dt><dd>{{ money(invoice.balance) }}</dd></div>
            </dl>
        </section>
        <aside class="space-y-4">
            <section class="ui-panel p-4 text-sm">
                <p>{{ t('fields.invoice_date') }}: {{ invoice.invoice_date }}</p>
                <p>{{ t('fields.due_date') }}: {{ invoice.due_date }}</p>
                <p class="ui-muted mt-2 whitespace-pre-wrap">{{ invoice.terms }}</p>
            </section>
            <section v-if="invoice.status !== 'cancelled' && invoice.status !== 'draft'" class="ui-panel p-4">
                <button v-if="can('invoices.cancel') && Number(invoice.paid_amount) <= 0" class="text-sm text-red-700" type="button" @click="showCancel = !showCancel">{{ t('invoices.cancel') }}</button>
                <button v-if="can('invoices.credit') && Number(invoice.balance) > 0" class="ms-3 text-sm text-orange-700" type="button" @click="showCredit = !showCredit">{{ t('invoices.credit') }}</button>
                <button v-if="can('installments.manage') && !invoice.installments.length" class="ms-3 text-sm font-medium" type="button" @click="showSchedule = !showSchedule">{{ t('invoices.schedule') }}</button>
                <form v-if="showCancel" class="mt-3 space-y-2" @submit.prevent="cancel.post(route('invoices.cancel', invoice.id))">
                    <p class="text-sm">{{ t('invoices.confirm_cancel') }}</p>
                    <input v-model="cancel.reason" required class="ui-control" :placeholder="t('fields.reason')" />
                    <button class="ui-btn ui-btn-danger">{{ t('actions.confirm') }}</button>
                </form>
                <form v-if="showCredit" class="mt-3 space-y-2" @submit.prevent="credit.post(route('invoices.credit', invoice.id))">
                    <input v-model="credit.amount" type="number" min="0.01" step="0.01" required class="ui-control" :placeholder="t('fields.amount')" />
                    <input v-model="credit.reason" required class="ui-control" :placeholder="t('fields.reason')" />
                    <p v-if="credit.errors.amount" class="text-sm text-red-600">{{ credit.errors.amount }}</p>
                    <button class="ui-btn">{{ t('actions.save') }}</button>
                </form>
                <form v-if="showSchedule" class="mt-3 space-y-2" @submit.prevent="schedule.post(route('invoices.schedule', invoice.id))">
                    <input v-model="schedule.count" type="number" min="2" max="36" required class="ui-control" />
                    <input v-model="schedule.first_due" type="date" required class="ui-control" />
                    <select v-model="schedule.frequency" class="ui-control">
                        <option value="monthly">{{ t('subscriptions.cycles.monthly') }}</option>
                        <option value="weekly">{{ t('invoices.weekly') }}</option>
                    </select>
                    <button class="ui-btn ui-btn-primary">{{ t('actions.save') }}</button>
                </form>
            </section>
        </aside>
    </div>
    <section v-if="invoice.installments.length" class="ui-panel mt-4 p-4">
        <h2 class="mb-2 font-medium">{{ t('nav.installments') }}</h2>
        <div v-for="row in invoice.installments" :key="row.id" class="flex items-center justify-between border-t py-2 text-sm">
            <span>#{{ row.sequence }} · {{ row.due_date }}</span>
            <span>{{ money(row.remaining) }}</span>
            <StatusBadge :status="row.status" />
        </div>
    </section>
    <section v-if="invoice.payments.length" class="ui-panel mt-4 p-4">
        <h2 class="mb-2 font-medium">{{ t('nav.payments') }}</h2>
        <Link v-for="payment in invoice.payments" :key="payment.id" :href="route('payments.show', payment.id)" class="flex justify-between border-t py-2 text-sm">
            <span>{{ payment.receipt_number }} · {{ payment.payment_date }}</span>
            <span>{{ money(payment.amount) }}</span>
        </Link>
    </section>
    <section v-if="invoice.adjustments.length" class="ui-panel mt-4 p-4 text-sm">
        <h2 class="mb-2 font-medium">{{ t('invoices.credits') }}</h2>
        <p v-for="row in invoice.adjustments" :key="row.id" class="border-t py-2">{{ money(row.amount) }} · {{ row.reason }} · {{ row.creator }}</p>
    </section>
</template>
