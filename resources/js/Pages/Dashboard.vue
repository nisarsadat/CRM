<script setup>
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ stats: Object, charts: Object, lists: Object, periods: Object });
const { t } = useI18n();
const icons = {
    customers_total: 'customers', customers_active: 'customers', customers_expired: 'calendar',
    customers_expiring: 'calendar', customers_new: 'plus', revenue_total: 'payments',
    revenue_month: 'payments', revenue_year: 'payments', outstanding: 'invoices',
    invoices_paid: 'invoices', invoices_unpaid: 'invoices', invoices_partial: 'invoices',
    installments_upcoming: 'installments',
};
const cards = computed(() => [
    ['customers_total', props.stats.customers_total],
    ['customers_active', props.stats.customers_active],
    ['customers_expired', props.stats.customers_expired],
    ['customers_expiring', props.stats.customers_expiring],
    ['customers_new', props.stats.customers_new],
    ['revenue_total', money(props.stats.revenue_total)],
    ['revenue_month', money(props.stats.revenue_month)],
    ['revenue_year', money(props.stats.revenue_year)],
    ['outstanding', money(props.stats.outstanding)],
    ['invoices_paid', props.stats.invoices_paid],
    ['invoices_unpaid', props.stats.invoices_unpaid],
    ['invoices_partial', props.stats.invoices_partial],
    ['installments_upcoming', props.stats.installments_upcoming],
]);
const axis = { labels: { style: { colors: '#71717a', fontSize: '11px' } }, axisBorder: { show: false }, axisTicks: { show: false } };
const revenueOptions = computed(() => ({
    chart: { toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent' },
    grid: { borderColor: document.documentElement.classList.contains('dark') ? '#27272a' : '#e4e4e7', strokeDashArray: 3 },
    stroke: { curve: 'smooth', width: 1.75 },
    fill: { opacity: 0.08 },
    dataLabels: { enabled: false },
    xaxis: { categories: props.charts.categories, ...axis },
    yaxis: { labels: { style: { colors: '#71717a', fontSize: '11px' } } },
    colors: ['#4f46e5'],
    theme: { mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
}));
const customerOptions = computed(() => ({ ...revenueOptions.value, colors: ['#71717a'], fill: { opacity: 1 }, plotOptions: { bar: { borderRadius: 3, columnWidth: '42%' } } }));
const planOptions = computed(() => ({
    labels: props.charts.distribution.map((item) => item.label),
    legend: { position: 'bottom', fontSize: '12px' },
    dataLabels: { enabled: false },
    stroke: { width: 0 },
    colors: ['#4f46e5', '#a1a1aa', '#d4d4d8', '#52525b'],
    plotOptions: { pie: { donut: { size: '72%' } } },
}));
const destinations = computed(() => ({
    customers_total: can('customers.view') ? route('customers.index') : null,
    customers_active: can('customers.view') ? route('customers.index', { state: 'active' }) : null,
    customers_expired: can('customers.view') ? route('customers.index', { state: 'expired' }) : null,
    customers_expiring: can('customers.view') ? route('customers.index', { state: 'expiring' }) : null,
    customers_new: can('customers.view') ? route('customers.index', { state: 'new' }) : null,
    revenue_total: can('payments.view') ? route('payments.index', { status: 'completed' }) : null,
    revenue_month: can('payments.view') ? route('payments.index', { status: 'completed', date_from: props.periods.month, date_to: props.periods.today }) : null,
    revenue_year: can('payments.view') ? route('payments.index', { status: 'completed', date_from: props.periods.year, date_to: props.periods.today }) : null,
    outstanding: can('invoices.view') ? route('invoices.index', { status: 'outstanding' }) : null,
    invoices_paid: can('invoices.view') ? route('invoices.index', { status: 'paid' }) : null,
    invoices_unpaid: can('invoices.view') ? route('invoices.index', { status: 'unpaid' }) : null,
    invoices_partial: can('invoices.view') ? route('invoices.index', { status: 'partial' }) : null,
    installments_upcoming: can('installments.view') ? route('installments.index', { status: 'upcoming' }) : null,
}));
const actions = [
    ['customers.create', 'customers.create', 'nav.customers'],
    ['subscriptions.create', 'subscriptions.create', 'nav.subscriptions'],
    ['invoices.create', 'invoices.create', 'nav.invoices'],
    ['payments.create', 'payments.create', 'nav.payments'],
].filter(([permission]) => can(permission));
</script>

<template>
    <Head :title="t('nav.dashboard')" />
    <PageHeader :title="t('nav.dashboard')" :description="t('dashboard.intro')">
        <Link v-for="[permission, name, label] in actions" :key="name" :href="route(name)" class="ui-btn">
            <Icon name="plus" /> {{ t(label) }}
        </Link>
    </PageHeader>
    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
        <component
            :is="destinations[key] ? 'Link' : 'article'"
            v-for="[key, value] in cards"
            :key="key"
            :href="destinations[key] || undefined"
            class="ui-panel flex items-center gap-3 px-3 py-2.5"
            :class="destinations[key] ? 'hover:bg-zinc-50 dark:hover:bg-zinc-900' : ''"
        >
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-md bg-zinc-100 text-zinc-500 dark:bg-zinc-900">
                <Icon :name="icons[key]" />
            </span>
            <div class="min-w-0">
                <p class="ui-muted truncate text-xs">{{ t('dashboard.' + key) }}</p>
                <p class="text-base font-semibold tabular-nums">{{ value }}</p>
            </div>
        </component>
    </div>
    <div class="mt-4 grid gap-3 xl:grid-cols-3">
        <section class="ui-panel p-4 xl:col-span-2">
            <h2 class="mb-2 text-sm font-medium">{{ t('dashboard.revenue_chart') }}</h2>
            <apexchart type="area" height="240" :options="revenueOptions" :series="[{ name: t('dashboard.revenue_total'), data: charts.revenue }]" />
        </section>
        <section class="ui-panel p-4">
            <h2 class="mb-2 text-sm font-medium">{{ t('dashboard.plan_chart') }}</h2>
            <apexchart v-if="charts.distribution.length" type="donut" height="240" :options="planOptions" :series="charts.distribution.map((item) => item.value)" />
            <p v-else class="ui-muted text-sm">{{ t('states.empty') }}</p>
        </section>
    </div>
    <section class="ui-panel mt-3 p-4">
        <h2 class="mb-2 text-sm font-medium">{{ t('dashboard.customer_chart') }}</h2>
        <apexchart type="bar" height="220" :options="customerOptions" :series="[{ name: t('dashboard.customers_new'), data: charts.customers }]" />
    </section>
    <div class="mt-3 grid gap-3 lg:grid-cols-3">
        <section class="ui-panel p-4">
            <h2 class="mb-1 text-sm font-medium">{{ t('dashboard.recent_payments') }}</h2>
            <Link v-for="item in lists.payments" :key="item.id" :href="route('payments.show', item.id)" class="flex items-center justify-between gap-3 border-t border-zinc-100 py-2 text-sm first:border-t-0 dark:border-zinc-800">
                <span class="min-w-0 truncate">{{ item.customer }}<span class="ui-muted block text-xs">{{ item.receipt_number }}</span></span>
                <span class="tabular-nums">{{ money(item.amount) }}</span>
            </Link>
        </section>
        <section class="ui-panel p-4">
            <h2 class="mb-1 text-sm font-medium">{{ t('dashboard.renewals') }}</h2>
            <Link v-for="item in lists.renewals" :key="item.id" :href="route('subscriptions.show', item.id)" class="flex items-center justify-between gap-3 border-t border-zinc-100 py-2 text-sm first:border-t-0 dark:border-zinc-800">
                <span class="min-w-0 truncate">{{ item.customer }}<span class="ui-muted block text-xs">{{ item.end_date }}</span></span>
                <StatusBadge :status="item.status" />
            </Link>
        </section>
        <section class="ui-panel p-4">
            <h2 class="mb-1 text-sm font-medium">{{ t('dashboard.activity') }}</h2>
            <p v-for="item in lists.activities" :key="item.id" class="border-t border-zinc-100 py-2 text-sm first:border-t-0 dark:border-zinc-800">
                {{ item.description }}<span class="ui-muted block text-xs">{{ item.user }}</span>
            </p>
        </section>
    </div>
</template>
