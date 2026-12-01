<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ settings: Object, timezones: Array, methods: Array });
const { t } = useI18n();
const form = useForm({ ...props.settings, logo: null, signature: null });
const method = useForm({ name: '', is_active: true });
function save() { form.transform((data) => ({ ...data, logo: form.logo, signature: form.signature })).put(route('settings.update'), { forceFormData: true }); }
</script>

<template>
    <Head :title="t('nav.settings')" />
    <form class="space-y-6" @submit.prevent="save">
        <div class="flex items-center justify-between">
            <h1 class="ui-title">{{ t('nav.settings') }}</h1>
            <button class="ui-btn ui-btn-primary" :disabled="form.processing">{{ t('actions.save') }}</button>
        </div>
        <section class="ui-panel grid gap-3 p-4 md:grid-cols-2">
            <h2 class="md:col-span-2 font-medium">{{ t('settings.company') }}</h2>
            <label class="text-sm">{{ t('fields.company_name') }}<input v-model="form.company_name" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.email') }}<input v-model="form.company_email" type="email" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.phone') }}<input v-model="form.company_phone" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.website') }}<input v-model="form.company_website" class="ui-control mt-1" /></label>
            <label class="text-sm md:col-span-2">{{ t('fields.address') }}<textarea v-model="form.company_address" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.signatory') }}<input v-model="form.signatory_name" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('fields.logo') }}<input type="file" accept="image/*" class="mt-1 block" @change="form.logo = $event.target.files[0]" /></label>
            <label class="text-sm">{{ t('fields.signature') }}<input type="file" accept="image/*" class="mt-1 block" @change="form.signature = $event.target.files[0]" /></label>
        </section>
        <section class="ui-panel grid gap-3 p-4 md:grid-cols-3">
            <h2 class="md:col-span-3 font-medium">{{ t('settings.numbering') }}</h2>
            <label class="text-sm">{{ t('settings.invoice_prefix') }}<input v-model="form.invoice_prefix" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('settings.receipt_prefix') }}<input v-model="form.receipt_prefix" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('settings.customer_prefix') }}<input v-model="form.customer_prefix" required class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('settings.padding') }}<input v-model="form.number_padding" type="number" min="3" max="10" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('settings.due_days') }}<input v-model="form.invoice_due_days" type="number" min="0" class="ui-control mt-1" /></label>
            <label class="text-sm md:col-span-3">{{ t('fields.terms') }}<textarea v-model="form.invoice_terms" class="ui-control mt-1" /></label>
        </section>
        <section class="ui-panel grid gap-3 p-4 md:grid-cols-3">
            <h2 class="md:col-span-3 font-medium">{{ t('settings.system') }}</h2>
            <label class="text-sm">{{ t('fields.timezone') }}
                <select v-model="form.timezone" class="ui-control mt-1">
                    <option v-for="zone in timezones" :key="zone" :value="zone">{{ zone }}</option>
                </select>
            </label>
            <label class="text-sm">{{ t('fields.date_format') }}
                <select v-model="form.date_format" class="ui-control mt-1">
                    <option value="Y-m-d">YYYY-MM-DD</option>
                    <option value="d/m/Y">DD/MM/YYYY</option>
                    <option value="m/d/Y">MM/DD/YYYY</option>
                </select>
            </label>
            <label class="text-sm">{{ t('fields.language') }}
                <select v-model="form.default_language" class="ui-control mt-1">
                    <option value="en">{{ t('languages.en') }}</option>
                    <option value="fa">{{ t('languages.fa') }}</option>
                    <option value="ps">{{ t('languages.ps') }}</option>
                </select>
            </label>
            <label class="text-sm">{{ t('settings.financial_year') }}<input v-model="form.financial_year_start_month" type="number" min="1" max="12" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('settings.expiring_days') }}<input v-model="form.expiring_soon_days" type="number" min="1" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('settings.intervals') }}<input v-model="form.notification_intervals" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('settings.installment_days') }}<input v-model="form.installment_reminder_days" type="number" min="1" class="ui-control mt-1" /></label>
            <label class="text-sm">{{ t('settings.backup_time') }}<input v-model="form.backup_time" type="time" class="ui-control mt-1" /></label>
            <label class="flex items-center gap-2 text-sm"><input v-model="form.backup_enabled" type="checkbox" /> {{ t('settings.backup_enabled') }}</label>
            <label class="flex items-center gap-2 text-sm"><input v-model="form.auto_generate_invoice" type="checkbox" /> {{ t('settings.auto_invoice') }}</label>
            <p class="ui-muted text-sm md:col-span-3">{{ t('settings.currency_locked') }}</p>
        </section>
    </form>
    <section class="ui-panel mt-6 p-4">
        <h2 class="mb-3 font-medium">{{ t('settings.methods') }}</h2>
        <form class="mb-3 flex flex-wrap gap-2" @submit.prevent="method.post(route('settings.methods.store'), { onSuccess: () => method.reset() })">
            <input v-model="method.name" required class="ui-control" :placeholder="t('fields.name')" />
            <button class="ui-btn ui-btn-primary">{{ t('actions.add') }}</button>
        </form>
        <form v-for="item in methods" :key="item.id" class="mb-2 flex flex-wrap items-center gap-2" @submit.prevent="method.name = item.name; method.is_active = item.is_active; method.put(route('settings.methods.update', item.id))">
            <input v-model="item.name" class="ui-control" />
            <label class="text-sm"><input v-model="item.is_active" type="checkbox" /> {{ t('status.active') }}</label>
            <button class="ui-btn" type="submit">{{ t('actions.save') }}</button>
        </form>
    </section>
</template>
