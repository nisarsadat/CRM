<script setup>
import { reactive, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import IconButton from '@/Components/IconButton.vue';
import Modal from '@/Components/Modal.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, money, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
defineProps({ plans: Array });
const { t } = useI18n();
const open = ref(false);
const editing = ref(null);
const form = useForm({
    name_en: '', name_fa: '', name_ps: '', description_en: '', description_fa: '', description_ps: '',
    is_active: true, sort_order: 0, features: [{ en: '', fa: '', ps: '' }],
    prices: { monthly: '', quarterly: '', yearly: '' },
});
function edit(plan = null) {
    editing.value = plan;
    form.clearErrors();
    form.name_en = plan?.name_en || '';
    form.name_fa = plan?.name_fa || '';
    form.name_ps = plan?.name_ps || '';
    form.description_en = plan?.description_en || '';
    form.description_fa = plan?.description_fa || '';
    form.description_ps = plan?.description_ps || '';
    form.is_active = plan?.is_active ?? true;
    form.sort_order = plan?.sort_order || 0;
    form.features = plan?.features?.length ? plan.features : [{ en: '', fa: '', ps: '' }];
    form.prices = { ...(plan?.prices || { monthly: '', quarterly: '', yearly: '' }) };
    open.value = true;
}
function save() {
    const options = { onSuccess: () => { open.value = false; } };
    if (editing.value) form.put(route('plans.update', editing.value.id), options);
    else form.post(route('plans.store'), options);
}
</script>

<template>
    <Head :title="t('nav.plans')" />
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h1 class="ui-title">{{ t('nav.plans') }}</h1>
            <p class="ui-muted text-sm">{{ t('plans.help') }}</p>
        </div>
        <button v-if="can('plans.manage')" class="ui-btn ui-btn-primary" type="button" @click="edit(null)"><Icon name="plus" /> {{ t('plans.new') }}</button>
    </div>
    <div class="grid gap-4 lg:grid-cols-3">
        <article v-for="plan in plans" :key="plan.id" class="ui-panel p-5">
            <div class="flex items-start justify-between">
                <h2 class="text-xl font-semibold">{{ plan.name }}</h2>
                <StatusBadge :status="plan.is_active ? 'active' : 'inactive'" />
            </div>
            <p class="mt-2 text-sm text-zinc-500">{{ plan.description }}</p>
            <ul class="mt-3 space-y-1 text-sm">
                <li v-for="feature in plan.features_text" :key="feature">• {{ feature }}</li>
            </ul>
            <dl class="mt-4 space-y-1 text-sm">
                <div class="flex justify-between"><dt>{{ t('subscriptions.cycles.monthly') }}</dt><dd>{{ money(plan.prices.monthly) }}</dd></div>
                <div class="flex justify-between"><dt>{{ t('subscriptions.cycles.quarterly') }}</dt><dd>{{ money(plan.prices.quarterly) }}</dd></div>
                <div class="flex justify-between"><dt>{{ t('subscriptions.cycles.yearly') }}</dt><dd>{{ money(plan.prices.yearly) }}</dd></div>
            </dl>
            <IconButton v-if="can('plans.manage')" class="mt-3" name="edit" :label="t('actions.edit')" @click="edit(plan)" />
        </article>
    </div>
    <Modal :show="open" :title="editing ? t('plans.edit') : t('plans.new')" @close="open = false">
        <form class="space-y-3" @submit.prevent="save">
            <div class="grid gap-2 md:grid-cols-3">
                <input v-model="form.name_en" required class="ui-control" :placeholder="t('fields.name') + ' EN'" />
                <input v-model="form.name_fa" class="ui-control" placeholder="دری" />
                <input v-model="form.name_ps" class="ui-control" placeholder="پښتو" />
            </div>
            <textarea v-model="form.description_en" class="ui-control" :placeholder="t('fields.description')" />
            <textarea v-model="form.description_fa" class="ui-control" placeholder="توضیح دری" />
            <textarea v-model="form.description_ps" class="ui-control" placeholder="پښتو تشریح" />
            <div class="grid gap-2 md:grid-cols-3">
                <label class="text-sm">{{ t('subscriptions.cycles.monthly') }}<input v-model="form.prices.monthly" type="number" min="0" step="0.01" required class="ui-control mt-1" /></label>
                <label class="text-sm">{{ t('subscriptions.cycles.quarterly') }}<input v-model="form.prices.quarterly" type="number" min="0" step="0.01" required class="ui-control mt-1" /></label>
                <label class="text-sm">{{ t('subscriptions.cycles.yearly') }}<input v-model="form.prices.yearly" type="number" min="0" step="0.01" required class="ui-control mt-1" /></label>
            </div>
            <div v-for="(feature, index) in form.features" :key="index" class="grid gap-2 md:grid-cols-3">
                <input v-model="feature.en" class="ui-control" placeholder="Feature" />
                <input v-model="feature.fa" class="ui-control" placeholder="ویژگی" />
                <input v-model="feature.ps" class="ui-control" placeholder="ځانګړتیا" />
            </div>
            <button class="text-sm font-medium" type="button" @click="form.features.push({ en: '', fa: '', ps: '' })">{{ t('actions.add') }}</button>
            <label class="flex items-center gap-2 text-sm"><input v-model="form.is_active" type="checkbox" /> {{ t('status.active') }}</label>
            <button class="ui-btn ui-btn-primary" :disabled="form.processing">{{ t('actions.save') }}</button>
        </form>
    </Modal>
</template>
