<script setup>
import { reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import IconButton from '@/Components/IconButton.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ customer: Object, tab: String, subscriptions: Object, invoices: Object, payments: Object, activities: Object });
const { t } = useI18n();
const confirmArchive = ref(false);
const documentForm = useForm({ title: '', file: null });
const tabs = ['overview', 'subscriptions', 'invoices', 'payments', 'documents', 'activity'];
function openTab(name) { router.get(route('customers.show', props.customer.id), { tab: name }, { preserveState: true, preserveScroll: true }); }
function upload() { documentForm.post(route('customers.documents.store', props.customer.id), { forceFormData: true, preserveScroll: true }); }
</script>

<template>
    <Head :title="customer.name" />
    <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-4">
            <img v-if="customer.photo_url" :src="customer.photo_url" class="h-12 w-12 rounded-lg object-cover" alt="" />
            <div v-else class="grid h-12 w-12 place-items-center rounded-lg bg-zinc-100 text-sm font-semibold dark:bg-zinc-800">{{ customer.name.slice(0, 1) }}</div>
            <div>
                <p class="ui-muted text-sm">{{ customer.customer_code }}</p>
                <h1 class="ui-title">{{ customer.name }}</h1>
                <p class="text-sm">{{ t('customers.' + customer.type) }} · {{ customer.phone }}</p>
            </div>
        </div>
        <div class="flex gap-2">
            <IconButton v-if="can('customers.update')" :href="route('customers.edit', customer.id)" name="edit" :label="t('actions.edit')" />
            <button v-if="can('customers.archive')" class="ui-btn" type="button" @click="confirmArchive = true">{{ customer.archived ? t('actions.restore') : t('actions.archive') }}</button>
        </div>
    </div>
    <div v-if="confirmArchive" class="ui-panel mb-4 border-amber-200 bg-amber-50 p-3 text-sm dark:border-amber-900 dark:bg-amber-950">
        {{ t('customers.confirm_archive') }}
        <button class="ms-3 font-medium" type="button" @click="router.post(route('customers.archive', customer.id))">{{ t('actions.confirm') }}</button>
        <button class="ms-2" type="button" @click="confirmArchive = false">{{ t('actions.cancel') }}</button>
    </div>
    <div class="ui-tabs mb-4">
        <button v-for="item in tabs" :key="item" class="ui-tab" :data-active="tab === item" type="button" @click="openTab(item)">{{ t('customers.tabs.' + item) }}</button>
    </div>
    <section v-if="tab === 'overview'" class="grid gap-4 md:grid-cols-2">
        <div class="ui-panel p-4">
            <p>{{ t('fields.email') }}: {{ customer.email || '—' }}</p>
            <p>{{ t('fields.whatsapp') }}: {{ customer.whatsapp || '—' }}</p>
            <p>{{ t('fields.address') }}: {{ customer.address || '—' }}, {{ customer.city }}, {{ customer.country }}</p>
            <p>{{ t('fields.registered_at') }}: {{ customer.registered_at }}</p>
            <p>{{ t('fields.notes') }}: {{ customer.notes || '—' }}</p>
        </div>
        <div class="ui-panel p-4">
            <p class="ui-muted text-sm">{{ t('fields.outstanding') }}</p>
            <p class="text-3xl font-semibold">{{ money(customer.outstanding) }}</p>
            <p class="mt-2 text-sm">{{ t('fields.plan') }}: {{ customer.plan || '—' }}</p>
            <StatusBadge v-if="customer.subscription_status" :status="customer.subscription_status" />
        </div>
    </section>
    <section v-else-if="tab === 'subscriptions'" class="ui-panel overflow-hidden">
        <Link v-for="item in subscriptions.data" :key="item.id" :href="route('subscriptions.show', item.id)" class="flex items-center justify-between border-b px-4 py-3 text-sm">
            <span>{{ item.plan }} · {{ item.start_date }} – {{ item.end_date }}</span>
            <StatusBadge :status="item.status" />
        </Link>
        <Pagination :paginator="subscriptions" />
    </section>
    <section v-else-if="tab === 'invoices'" class="ui-panel overflow-hidden">
        <Link v-for="item in invoices.data" :key="item.id" :href="route('invoices.show', item.id)" class="flex items-center justify-between border-b px-4 py-3 text-sm">
            <span>{{ item.invoice_number }} · {{ money(item.balance) }}</span>
            <StatusBadge :status="item.status" />
        </Link>
        <Pagination :paginator="invoices" />
    </section>
    <section v-else-if="tab === 'payments'" class="ui-panel overflow-hidden">
        <Link v-for="item in payments.data" :key="item.id" :href="route('payments.show', item.id)" class="flex items-center justify-between border-b px-4 py-3 text-sm">
            <span>{{ item.receipt_number }} · {{ item.payment_date }}</span>
            <span>{{ money(item.amount) }}</span>
        </Link>
        <Pagination :paginator="payments" />
    </section>
    <section v-else-if="tab === 'documents'" class="space-y-4">
        <form v-if="can('customers.documents')" class="ui-panel grid gap-2 p-4 md:grid-cols-3" @submit.prevent="upload">
            <input v-model="documentForm.title" required class="ui-control" :placeholder="t('fields.title')" />
            <input type="file" required @change="documentForm.file = $event.target.files[0]" />
            <button class="ui-btn ui-btn-primary">{{ t('actions.upload') }}</button>
        </form>
        <div v-for="document in customer.documents" :key="document.id" class="ui-panel flex items-center justify-between px-4 py-3 text-sm">
            <a :href="document.url">{{ document.title }}</a>
            <IconButton v-if="can('customers.documents')" name="trash" :label="t('actions.delete')" @click="router.delete(route('customers.documents.destroy', [customer.id, document.id]))" />
        </div>
    </section>
    <section v-else class="ui-panel overflow-hidden">
        <p v-for="item in activities.data" :key="item.id" class="border-b px-4 py-3 text-sm">{{ item.description }}<br><span class="ui-muted text-xs">{{ item.created_at }}</span></p>
        <Pagination :paginator="activities" />
    </section>
</template>
