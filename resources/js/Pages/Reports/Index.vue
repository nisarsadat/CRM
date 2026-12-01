<script setup>
import { reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Icon from '@/Components/Icon.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ types: Array, filters: Object, report: Object, plans: Array, customers: Array, users: Array });
const { t } = useI18n();
const open = ref({});
const form = reactive({
    type: props.filters.type || 'revenue',
    date_from: props.filters.date_from || '',
    date_to: props.filters.date_to || '',
    plan_id: props.filters.plan_id || '',
    customer_id: props.filters.customer_id || '',
    status: props.filters.status || '',
    group: props.filters.group || 'month',
    user_id: props.filters.user_id || '',
    q: props.filters.q || '',
});
function apply() { router.get(route('reports.index'), form, { preserveState: true, replace: true }); }
function cell(row, column) {
    const value = row[column.key];
    if (value === '' || value === null || value === undefined) return '';
    if (column.format === 'money') return money(value);
    if (column.format === 'customer_type') return t('customers.' + value);
    if (column.format === 'cycle') return t('subscriptions.cycles.' + value);
    if (column.format === 'change_type') return t('subscriptions.change_types.' + value);
    if (column.format === 'timing') return t('status.' + value);
    if (column.format === 'status') return value;
    return value ?? '';
}
function toggle(row) {
    if (!row.history) return;
    open.value = { ...open.value, [row.customer_id]: !open.value[row.customer_id] };
}
function exportUrl(format) {
    return route('reports.export', { ...form, format });
}
</script>

<template>
    <Head :title="t('nav.reports')" />
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="ui-title">{{ t('reports.types.' + form.type) }}</h1>
        <div v-if="can('reports.export')" class="flex gap-2 text-sm">
            <a class="ui-btn" :href="exportUrl('csv')">CSV</a>
            <a class="ui-btn" :href="exportUrl('xlsx')">Excel</a>
            <a class="ui-btn" :href="exportUrl('pdf')">PDF</a>
            <button class="ui-icon-btn tip" type="button" :data-tip="t('actions.print')" :aria-label="t('actions.print')" @click="window.print()"><Icon name="print" /></button>
        </div>
    </div>
    <form class="mb-4 grid gap-2 md:grid-cols-4" @submit.prevent="apply">
        <select v-model="form.type" class="ui-control">
            <option v-for="type in types" :key="type" :value="type">{{ t('reports.types.' + type) }}</option>
        </select>
        <input v-model="form.date_from" type="date" class="ui-control" />
        <input v-model="form.date_to" type="date" class="ui-control" />
        <select v-model="form.group" class="ui-control">
            <option v-for="group in ['day', 'month', 'quarter', 'year']" :key="group" :value="group">{{ t('reports.groups.' + group) }}</option>
        </select>
        <select v-model="form.plan_id" class="ui-control">
            <option value="">{{ t('fields.plan') }}</option>
            <option v-for="plan in plans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
        </select>
        <select v-model="form.customer_id" class="ui-control">
            <option value="">{{ t('fields.customer') }}</option>
            <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.name }}</option>
        </select>
        <select v-model="form.status" class="ui-control">
            <option value="">{{ t('fields.status') }}</option>
            <option v-for="status in ['paid', 'unpaid', 'partially_paid', 'overdue', 'issued', 'draft', 'cancelled']" :key="status" :value="status">{{ t('status.' + status) }}</option>
        </select>
        <select v-model="form.user_id" class="ui-control">
            <option value="">{{ t('fields.employee') }}</option>
            <option v-for="user in users" :key="user.id" :value="user.id">{{ user.name }}</option>
        </select>
        <button class="ui-btn ui-btn-primary">{{ t('actions.filter') }}</button>
    </form>
    <div v-if="report.summary?.length" class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article v-for="card in report.summary" :key="card.key" class="ui-panel p-4">
            <p class="ui-muted text-sm">{{ t('reports.summary.' + card.key) }}</p>
            <p class="ui-title mt-1">{{ card.format === 'money' ? money(card.value) : card.value }}</p>
        </article>
    </div>
    <section v-if="report.chart?.series?.length" class="ui-panel mb-4 p-4">
        <apexchart type="bar" height="280" :options="{ chart: { toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent' }, dataLabels: { enabled: false }, grid: { borderColor: '#e4e4e7', strokeDashArray: 3 }, plotOptions: { bar: { borderRadius: 3, columnWidth: '46%' } }, xaxis: { categories: report.chart.categories, labels: { style: { colors: '#71717a', fontSize: '11px' } }, axisBorder: { show: false }, axisTicks: { show: false } }, colors: ['#4f46e5'] }" :series="report.chart.series.map((item) => ({ name: t('reports.series.' + item.name), data: item.data }))" />
    </section>
    <div class="ui-table-wrap">
        <table v-if="report.rows.data.length" class="ui-table">
            <thead >
                <tr><th v-for="column in report.columns" :key="column.key" >{{ t('reports.columns.' + column.key) }}</th></tr>
            </thead>
            <tbody>
                <template v-for="(row, index) in report.rows.data" :key="row.customer_id || index">
                    <tr :class="row.history ? 'cursor-pointer' : ''" @click="toggle(row)">
                        <td v-for="column in report.columns" :key="column.key">
                            <StatusBadge v-if="column.format === 'status' && row[column.key]" :status="row[column.key]" />
                            <span v-else>{{ cell(row, column) }}</span>
                        </td>
                    </tr>
                    <tr v-if="row.history && open[row.customer_id]">
                        <td :colspan="report.columns.length" class="bg-zinc-50 dark:bg-zinc-900/60">
                            <p class="mb-2 text-xs font-medium text-zinc-500">{{ t('reports.history') }}</p>
                            <table v-if="row.history.length" class="w-full text-xs">
                                <thead>
                                    <tr class="text-start text-zinc-500">
                                        <th class="py-1 pe-3 font-medium">{{ t('reports.columns.plan') }}</th>
                                        <th class="py-1 pe-3 font-medium">{{ t('reports.columns.change_type') }}</th>
                                        <th class="py-1 pe-3 font-medium">{{ t('reports.columns.cycle') }}</th>
                                        <th class="py-1 pe-3 font-medium">{{ t('reports.columns.start_date') }}</th>
                                        <th class="py-1 pe-3 font-medium">{{ t('reports.columns.end_date') }}</th>
                                        <th class="py-1 pe-3 font-medium">{{ t('reports.columns.remaining_days') }}</th>
                                        <th class="py-1 pe-3 font-medium">{{ t('reports.columns.list_price') }}</th>
                                        <th class="py-1 pe-3 font-medium">{{ t('reports.columns.total') }}</th>
                                        <th class="py-1 font-medium">{{ t('reports.columns.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(item, itemIndex) in row.history" :key="itemIndex" class="border-t border-zinc-200 dark:border-zinc-800">
                                        <td class="py-1.5 pe-3">{{ item.plan }}</td>
                                        <td class="py-1.5 pe-3">{{ item.change_type ? t('subscriptions.change_types.' + item.change_type) : '' }}</td>
                                        <td class="py-1.5 pe-3">{{ item.cycle ? t('subscriptions.cycles.' + item.cycle) : '' }}</td>
                                        <td class="py-1.5 pe-3">{{ item.start_date }}</td>
                                        <td class="py-1.5 pe-3">{{ item.end_date }}</td>
                                        <td class="py-1.5 pe-3">{{ item.remaining_days }}</td>
                                        <td class="py-1.5 pe-3">{{ money(item.list_price) }}</td>
                                        <td class="py-1.5 pe-3">{{ money(item.total) }}</td>
                                        <td class="py-1.5"><StatusBadge :status="item.status" /></td>
                                    </tr>
                                </tbody>
                            </table>
                            <p v-else class="text-sm text-zinc-500">{{ t('reports.no_history') }}</p>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
        <EmptyState v-else :title="t('states.empty')" />
    </div>
    <div v-if="report.rows.last_page > 1" class="mt-4 flex gap-2 text-sm">
        <button v-for="link in report.rows.links" :key="link.label + String(link.url)" type="button" class="ui-btn h-8 px-2.5" :disabled="!link.url" :class="link.active ? 'ui-btn-primary' : ''" @click="link.url && router.visit(link.url, { preserveState: true })">{{ link.label }}</button>
    </div>
</template>
