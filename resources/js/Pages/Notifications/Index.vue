<script setup>
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
defineProps({ notifications: Object, filters: Object });
const { t } = useI18n();
</script>

<template>
    <Head :title="t('nav.notifications')" />
    <div class="mb-4 flex items-center justify-between">
        <h1 class="ui-title">{{ t('nav.notifications') }}</h1>
        <button class="ui-btn" type="button" @click="router.post(route('notifications.read-all'))">{{ t('actions.read_all') }}</button>
    </div>
    <div class="ui-tabs mb-4">
        <button v-for="status in ['', 'unread', 'read']" :key="status" class="ui-tab" :data-active="(filters.status || '') === status" type="button" @click="router.get(route('notifications.index'), { status }, { preserveState: true })">{{ t(status ? 'status.' + status : 'actions.all') }}</button>
    </div>
    <div v-if="notifications.data.length" class="space-y-2">
        <Link v-for="item in notifications.data" :key="item.id" :href="route('notifications.read', item.id)" method="post" class="ui-panel block px-4 py-3" :class="item.read ? 'opacity-70' : ''">
            <p class="font-medium">{{ item.title }}</p>
            <p class="ui-muted text-sm">{{ item.body }}</p>
        </Link>
    </div>
    <EmptyState v-else :title="t('states.empty')" />
    <Pagination :paginator="notifications" />
</template>
