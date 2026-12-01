<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
defineProps({ activities: Object });
const { t } = useI18n();
</script>

<template>
    <Head :title="t('nav.activity')" />
    <div class="mb-4 flex items-center justify-between">
        <h1 class="ui-title">{{ t('nav.activity') }}</h1>
        <Link :href="route('activity.logins')" class="ui-btn">{{ t('activity.logins') }}</Link>
    </div>
    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead ><tr>
                <th >{{ t('fields.date') }}</th>
                <th >{{ t('fields.employee') }}</th>
                <th >{{ t('fields.description') }}</th>
                <th >{{ t('fields.ip') }}</th>
            </tr></thead>
            <tbody>
                <tr v-for="row in activities.data" :key="row.id" >
                    <td >{{ row.created_at }}</td>
                    <td >{{ row.user || t('reports.system') }}</td>
                    <td >{{ row.description }}</td>
                    <td >{{ row.ip_address }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <Pagination :paginator="activities" />
</template>
