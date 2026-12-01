<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FilterPopover from '@/Components/FilterPopover.vue';
import Icon from '@/Components/Icon.vue';
import IconButton from '@/Components/IconButton.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ payments: Object, filters: Object, methods: Array });
const { t } = useI18n();
const form = reactive({
    q: props.filters.q || '',
    status: props.filters.status || '',
    method: props.filters.method || '',
    date_from: props.filters.date_from || '',
    date_to: props.filters.date_to || '',
});
function apply() { router.get(route('payments.index'), form, { preserveState: true, replace: true }); }
</script>

<template>
    <Head :title="t('nav.payments')" />
    <PageHeader :title="t('nav.payments')">
        <Link v-if="can('payments.create')" :href="route('payments.create')" class="ui-btn ui-btn-primary">
            <Icon name="plus" /> {{ t('payments.record') }}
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
                <option value="completed">{{ t('status.completed') }}</option>
                <option value="voided">{{ t('status.voided') }}</option>
            </select>
            <input v-model="form.date_from" type="date" class="ui-control" :aria-label="t('fields.start_date')" />
            <input v-model="form.date_to" type="date" class="ui-control" :aria-label="t('fields.end_date')" />
            <select v-model="form.method" class="ui-control">
                <option value="">{{ t('fields.method') }}</option>
                <option v-for="method in methods" :key="method.id" :value="method.id">{{ method.name }}</option>
            </select>
            <button class="ui-btn ui-btn-primary w-full">{{ t('actions.filter') }}</button>
        </FilterPopover>
    </form>
    <div class="ui-table-wrap">
        <table v-if="payments.data.length" class="ui-table">
            <thead>
                <tr>
                    <th>{{ t('fields.number') }}</th>
                    <th>{{ t('fields.customer') }}</th>
                    <th>{{ t('fields.invoice') }}</th>
                    <th>{{ t('fields.method') }}</th>
                    <th>{{ t('fields.date') }}</th>
                    <th>{{ t('fields.amount') }}</th>
                    <th>{{ t('fields.status') }}</th>
                    <th><span class="sr-only">{{ t('actions.view') }}</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="payment in payments.data" :key="payment.id">
                    <td><Link class="font-medium" :href="route('payments.show', payment.id)">{{ payment.receipt_number }}</Link></td>
                    <td>{{ payment.customer }}</td>
                    <td>{{ payment.invoice_number }}</td>
                    <td>{{ payment.method }}</td>
                    <td>{{ payment.payment_date }}</td>
                    <td class="tabular-nums">{{ money(payment.amount) }}</td>
                    <td><StatusBadge :status="payment.status" /></td>
                    <td class="text-end"><IconButton :href="route('payments.show', payment.id)" name="view" :label="t('actions.view')" /></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else :title="t('states.empty')" />
    </div>
    <Pagination :paginator="payments" />
</template>
