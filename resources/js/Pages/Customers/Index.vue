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
import { can, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ customers: Object, filters: Object, countries: Array });
const { t } = useI18n();
const form = reactive({ ...props.filters });
function apply() { router.get(route('customers.index'), form, { preserveState: true, replace: true }); }
function sort(column) {
    form.sort = column;
    form.direction = props.filters.sort === column && props.filters.direction !== 'asc' ? 'asc' : 'desc';
    apply();
}
</script>

<template>
    <Head :title="t('nav.customers')" />
    <PageHeader :title="t('nav.customers')">
        <Link v-if="can('customers.create')" :href="route('customers.create')" class="ui-btn ui-btn-primary">
            <Icon name="plus" /> {{ t('customers.new') }}
        </Link>
    </PageHeader>
    <form class="mb-3 flex items-center gap-2" @submit.prevent="apply">
        <div class="relative min-w-0 max-w-sm flex-1">
            <Icon name="search" class="pointer-events-none absolute start-2.5 top-2 text-zinc-400" />
            <input v-model="form.q" class="ui-control ps-8" :placeholder="t('actions.search')" />
        </div>
        <FilterPopover>
            <select v-model="form.type" class="ui-control">
                <option value="">{{ t('fields.type') }}</option>
                <option value="individual">{{ t('customers.individual') }}</option>
                <option value="corporate">{{ t('customers.corporate') }}</option>
            </select>
            <select v-model="form.state" class="ui-control">
                <option value="">{{ t('customers.active_records') }}</option>
                <option value="all">{{ t('actions.all') }}</option>
                <option value="active">{{ t('status.active') }}</option>
                <option value="expiring">{{ t('status.expiring_soon') }}</option>
                <option value="expired">{{ t('status.expired') }}</option>
                <option value="pending">{{ t('status.pending') }}</option>
                <option value="new">{{ t('customers.registered_month') }}</option>
                <option value="archived">{{ t('status.archived') }}</option>
                <option value="none">{{ t('customers.no_subscription') }}</option>
            </select>
            <select v-model="form.country" class="ui-control">
                <option value="">{{ t('fields.country') }}</option>
                <option v-for="country in countries" :key="country" :value="country">{{ country }}</option>
            </select>
            <button class="ui-btn ui-btn-primary w-full">{{ t('actions.filter') }}</button>
        </FilterPopover>
    </form>
    <div class="ui-table-wrap">
        <table v-if="customers.data.length" class="ui-table">
            <thead>
                <tr>
                    <th v-for="column in ['customer_code', 'name', 'type', 'phone', 'city', 'registered_at']" :key="column" class="cursor-pointer" @click="sort(column === 'name' ? 'full_name' : column)">{{ t('fields.' + (column === 'customer_code' ? 'code' : column)) }}</th>
                    <th>{{ t('fields.status') }}</th>
                    <th><span class="sr-only">{{ t('actions.view') }}</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="customer in customers.data" :key="customer.id">
                    <td><Link :href="route('customers.show', customer.id)" class="font-medium">{{ customer.customer_code }}</Link></td>
                    <td>{{ customer.name }}</td>
                    <td>{{ t('customers.' + customer.type) }}</td>
                    <td><span dir="ltr">{{ customer.phone }}</span></td>
                    <td>{{ customer.city }}</td>
                    <td>{{ customer.registered_at }}</td>
                    <td><StatusBadge v-if="customer.subscription_status" :status="customer.subscription_status" /><span v-else-if="customer.archived">{{ t('status.archived') }}</span></td>
                    <td class="text-end"><IconButton :href="route('customers.show', customer.id)" name="view" :label="t('actions.view')" /></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else :title="t('states.empty')" />
    </div>
    <Pagination :paginator="customers" />
</template>
