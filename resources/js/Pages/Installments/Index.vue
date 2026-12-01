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
import { money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ installments: Object, filters: Object });
const { t } = useI18n();
const form = reactive({ q: props.filters.q || '', status: props.filters.status || '' });
function apply() { router.get(route('installments.index'), form, { preserveState: true, replace: true }); }
</script>

<template>
    <Head :title="t('nav.installments')" />
    <PageHeader :title="t('nav.installments')" />
    <form class="mb-3 flex items-center gap-2" @submit.prevent="apply">
        <div class="relative min-w-0 max-w-sm flex-1">
            <Icon name="search" class="pointer-events-none absolute start-2.5 top-2 text-zinc-400" />
            <input v-model="form.q" class="ui-control ps-8" :placeholder="t('actions.search')" />
        </div>
        <FilterPopover>
            <select v-model="form.status" class="ui-control">
                <option value="">{{ t('actions.all') }}</option>
                <option v-for="status in ['upcoming', 'overdue', 'partial', 'paid']" :key="status" :value="status">{{ t('status.' + status) }}</option>
            </select>
            <button class="ui-btn ui-btn-primary w-full">{{ t('actions.filter') }}</button>
        </FilterPopover>
    </form>
    <div class="ui-table-wrap">
        <table v-if="installments.data.length" class="ui-table">
            <thead>
                <tr>
                    <th>{{ t('fields.invoice') }}</th>
                    <th>{{ t('fields.customer') }}</th>
                    <th>{{ t('fields.due_date') }}</th>
                    <th>{{ t('fields.amount') }}</th>
                    <th>{{ t('fields.paid') }}</th>
                    <th>{{ t('fields.balance') }}</th>
                    <th>{{ t('fields.status') }}</th>
                    <th><span class="sr-only">{{ t('actions.view') }}</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in installments.data" :key="row.id">
                    <td><Link class="font-medium" :href="route('invoices.show', row.invoice_id)">{{ row.invoice_number }} #{{ row.sequence }}</Link></td>
                    <td>{{ row.customer }}</td>
                    <td>{{ row.due_date }}</td>
                    <td class="tabular-nums">{{ money(row.amount) }}</td>
                    <td class="tabular-nums">{{ money(row.paid_amount) }}</td>
                    <td class="tabular-nums">{{ money(row.remaining) }}</td>
                    <td><StatusBadge :status="row.status" /></td>
                    <td class="text-end"><IconButton :href="route('invoices.show', row.invoice_id)" name="view" :label="t('actions.view')" /></td>
                </tr>
            </tbody>
        </table>
        <EmptyState v-else :title="t('states.empty')" />
    </div>
    <Pagination :paginator="installments" />
</template>
