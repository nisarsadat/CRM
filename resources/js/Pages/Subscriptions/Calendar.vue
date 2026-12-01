<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
const props = defineProps({ month: String, events: Array });
const { t } = useI18n();
const start = computed(() => new Date(props.month + 'T00:00:00'));
const days = computed(() => {
    const first = new Date(start.value.getFullYear(), start.value.getMonth(), 1);
    const gridStart = new Date(first);
    gridStart.setDate(1 - first.getDay());
    return Array.from({ length: 42 }, (_, index) => {
        const date = new Date(gridStart);
        date.setDate(gridStart.getDate() + index);
        const key = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        return { key, label: date.getDate(), inMonth: date.getMonth() === start.value.getMonth(), events: props.events.filter((event) => event.end_date === key) };
    });
});
function shift(amount) {
    const date = new Date(start.value);
    date.setMonth(date.getMonth() + amount);
    const month = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-01`;
    router.get(route('subscriptions.calendar'), { month }, { preserveState: true });
}
</script>

<template>
    <Head :title="t('nav.calendar')" />
    <PageHeader :title="t('subscriptions.renewal_calendar')">
        <button class="ui-icon-btn tip" type="button" :data-tip="t('actions.previous')" :aria-label="t('actions.previous')" @click="shift(-1)"><Icon name="chevron" class="ltr:rotate-90 rtl:-rotate-90" /></button>
        <span class="px-1 text-sm tabular-nums">{{ month.slice(0, 7) }}</span>
        <button class="ui-icon-btn tip" type="button" :data-tip="t('actions.next')" :aria-label="t('actions.next')" @click="shift(1)"><Icon name="chevron" class="ltr:-rotate-90 rtl:rotate-90" /></button>
    </PageHeader>
    <div class="ui-panel overflow-hidden">
        <div class="grid grid-cols-7">
            <div v-for="day in days" :key="day.key" class="min-h-24 border-b border-e border-zinc-100 p-2 text-sm dark:border-zinc-800" :class="day.inMonth ? '' : 'opacity-40'">
                <p class="text-xs tabular-nums">{{ day.label }}</p>
                <Link v-for="event in day.events" :key="event.id" :href="route('subscriptions.show', event.id)" class="mt-1 block truncate rounded bg-zinc-100 px-1 text-xs dark:bg-zinc-800">{{ event.customer }}</Link>
            </div>
        </div>
    </div>
</template>
