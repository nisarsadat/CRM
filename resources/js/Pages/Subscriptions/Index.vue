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
const props = defineProps({ subscriptions: Object, filters: Object, plans: Array });
const { t } = useI18n();
const form = reactive({ status: props.filters.status || '', plan_id: props.filters.plan_id || '', cycle: props.filters.cycle || '', q: props.filters.q || '' });
function apply() { router.get(route('subscriptions.index'), form, { preserveState: true, replace: true }); }
</script>

<template>
    <Head :title="t('nav.subscriptions')" />
    <PageHeader :title="t('nav.subscriptions')">
        <Link :href="route('subscriptions.calendar')" class="ui-btn">
            <Icon name="calendar" /> {{ t('nav.calendar') }}
        </Link>
        <Link v-if="can('subscriptions.create')" :href="route('subscriptions.create')" class="ui-btn ui-btn-primary">
            <Icon name="plus" /> {{ t('subscriptions.new') }}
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
                <option v-for="status in ['active', 'expiring_soon', 'expired', 'pending', 'cancelled']" :key="status" :value="status">{{ t('status.' + status) }}</option>
            </select>
            <select v-model="form.plan_id" class="ui-control">
                <option value="">{{ t('fields.plan') }}</option>
                <option v-for="plan in plans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
            </select>
            <select v-model="form.cycle" class="ui-control">
                <option value="">{{ t('fields.cycle') }}</option>
                <option v-for="cycle in ['monthly', 'quarterly', 'yearly']" :key="cycle" :value="cycle">{{ t('subscriptions.cycles.' + cycle) }}</option>
            </select>
            <button class="ui-btn ui-btn-primary w-full">{{ t('actions.filter') }}</button>
        </FilterPopover>
    </form>
    <div class="ui-table-wrap">
        <table v-if="subscriptions.data.length" class="ui-table">
            <thead>
                <tr>
                    <th>{{ t('fields.customer') }}</th>
                    <th>{{ t('fields.plan') }}</th>
                    <th>{{ t('fields.dates') }}</th>
                    <th>{{ t('fields.remaining') }}</th>
                    <th>{{ t('fields.total') }}</th>
                    <th>{{ t('fields.status') }}</th>
                    <th><span class="sr-only">{{ t('actions.view') }}</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in subscriptions.data" :key="item.id">
                    <td><Link class="font-medium" :href="route('subscriptions.show', item.id)">{{ item.customer }}</Link></td>
                    <td>{{ item.plan }}<span class="ui-muted block text-xs">{{ t('subscriptions.cycles.' + item.billing_cycle) }}</span></td>
                    <td>{{ item.start_date }} – {{ item.end_date }}</td>
                    <td class="tabular-nums">{{ item.remaining_days }}</td>
                    <td class="tabular-nums">{{ money(item.total) }}</td>
                    <td><StatusBadge :status="item.status" /></td>
                    <td class="text-end"><IconButton :href="route('subscriptions.show', item.id)" name="view" :label="t('actions.view')" /></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else :title="t('states.empty')" />
    </div>
    <Pagination :paginator="subscriptions" />
</template>
