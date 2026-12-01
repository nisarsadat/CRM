<script setup>
import { reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ColumnPicker from '@/Components/ColumnPicker.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FilterPopover from '@/Components/FilterPopover.vue';
import Icon from '@/Components/Icon.vue';
import IconButton from '@/Components/IconButton.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ invoices: Object, filters: Object });
const { t } = useI18n();
const form = reactive({ q: props.filters.q || '', status: props.filters.status || '' });
const visible = ref(['number', 'customer', 'invoice_date', 'due_date', 'total', 'paid', 'balance', 'status']);
function apply() { router.get(route('invoices.index'), form, { preserveState: true, replace: true }); }
</script>

<template>
    <Head :title="t('nav.invoices')" />
    <PageHeader :title="t('nav.invoices')">
        <ColumnPicker v-model="visible" :columns="['number', 'customer', 'invoice_date', 'due_date', 'total', 'paid', 'balance', 'status']" />
        <Link v-if="can('invoices.create')" :href="route('invoices.create')" class="ui-btn ui-btn-primary">
            <Icon name="plus" /> {{ t('invoices.new') }}
        </Link>
    </PageHeader>
    <form class="mb-3 flex items-center gap-2" @submit.prevent="apply">
        <div class="relative min-w-0 max-w-sm flex-1">
            <Icon name="search" class="pointer-events-none absolute start-2.5 top-2 text-zinc-400" />
            <input v-model="form.q" class="ui-control ps-8" :placeholder="t('actions.search')" />
        </div>
        <FilterPopover>
            <select v-model="form.status" class="ui-control">
                <option value="">{{ t('fields.status') }}</option>
                <option v-for="status in ['outstanding', 'unpaid', 'partial', 'draft', 'issued', 'paid', 'partially_paid', 'overdue', 'cancelled']" :key="status" :value="status">{{ t(status === 'partial' ? 'status.partially_paid' : 'status.' + status) }}</option>
            </select>
            <button class="ui-btn ui-btn-primary w-full">{{ t('actions.filter') }}</button>
        </FilterPopover>
    </form>
    <div class="ui-table-wrap">
        <table v-if="invoices.data.length" class="ui-table">
            <thead>
                <tr>
                    <th v-if="visible.includes('number')">{{ t('fields.number') }}</th>
                    <th v-if="visible.includes('customer')">{{ t('fields.customer') }}</th>
                    <th v-if="visible.includes('invoice_date')">{{ t('fields.invoice_date') }}</th>
                    <th v-if="visible.includes('due_date')">{{ t('fields.due_date') }}</th>
                    <th v-if="visible.includes('total')">{{ t('fields.total') }}</th>
                    <th v-if="visible.includes('paid')">{{ t('fields.paid') }}</th>
                    <th v-if="visible.includes('balance')">{{ t('fields.balance') }}</th>
                    <th v-if="visible.includes('status')">{{ t('fields.status') }}</th>
                    <th><span class="sr-only">{{ t('actions.view') }}</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="invoice in invoices.data" :key="invoice.id">
                    <td v-if="visible.includes('number')"><Link class="font-medium" :href="route('invoices.show', invoice.id)">{{ invoice.invoice_number }}</Link></td>
                    <td v-if="visible.includes('customer')">{{ invoice.customer }}</td>
                    <td v-if="visible.includes('invoice_date')">{{ invoice.invoice_date }}</td>
                    <td v-if="visible.includes('due_date')">{{ invoice.due_date }}</td>
                    <td v-if="visible.includes('total')" class="tabular-nums">{{ money(invoice.total) }}</td>
                    <td v-if="visible.includes('paid')" class="tabular-nums">{{ money(invoice.paid_amount) }}</td>
                    <td v-if="visible.includes('balance')" class="tabular-nums">{{ money(invoice.balance) }}</td>
                    <td v-if="visible.includes('status')"><StatusBadge :status="invoice.status" /></td>
                    <td class="text-end"><IconButton :href="route('invoices.show', invoice.id)" name="view" :label="t('actions.view')" /></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else :title="t('states.empty')" />
    </div>
    <Pagination :paginator="invoices" />
</template>
