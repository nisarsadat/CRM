<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
defineProps({ logins: Object });
const { t } = useI18n();
</script>

<template>
    <Head :title="t('activity.logins')" />
    <div class="mb-4 flex items-center justify-between">
        <h1 class="ui-title">{{ t('activity.logins') }}</h1>
        <Link :href="route('activity.index')" class="ui-btn">{{ t('nav.activity') }}</Link>
    </div>
    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead ><tr>
                <th >{{ t('fields.date') }}</th>
                <th >{{ t('fields.email') }}</th>
                <th >{{ t('fields.employee') }}</th>
                <th >{{ t('fields.status') }}</th>
                <th >{{ t('fields.ip') }}</th>
            </tr></thead>
            <tbody>
                <tr v-for="row in logins.data" :key="row.id" >
                    <td >{{ row.created_at }}</td>
                    <td >{{ row.email }}</td>
                    <td >{{ row.user || '—' }}</td>
                    <td ><StatusBadge :status="row.successful ? 'successful' : 'failed'" /></td>
                    <td >{{ row.ip_address }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <Pagination :paginator="logins" />
</template>
