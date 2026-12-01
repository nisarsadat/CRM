<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import IconButton from '@/Components/IconButton.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { can, useI18n } from '@/composables/useCrm';

defineOptions({ layout: AppLayout });
defineProps({ users: Object });
const { t } = useI18n();
</script>

<template>
    <Head :title="t('nav.users')" />
    <PageHeader :title="t('nav.users')">
        <Link v-if="can('users.manage')" :href="route('users.create')" class="ui-btn ui-btn-primary">
            <Icon name="plus" /> {{ t('users.new') }}
        </Link>
    </PageHeader>
    <div class="ui-table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>{{ t('fields.name') }}</th>
                    <th>{{ t('fields.email') }}</th>
                    <th>{{ t('fields.role') }}</th>
                    <th>{{ t('fields.locale') }}</th>
                    <th>{{ t('fields.status') }}</th>
                    <th>{{ t('users.last_login') }}</th>
                    <th><span class="sr-only">{{ t('actions.edit') }}</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="user in users.data" :key="user.id">
                    <td class="font-medium">{{ user.name }}</td>
                    <td>{{ user.email }}</td>
                    <td>{{ user.role }}</td>
                    <td>{{ t('languages.' + user.locale) }}</td>
                    <td><StatusBadge :status="user.is_active ? 'active' : 'inactive'" /></td>
                    <td>{{ user.last_login_at || '—' }}</td>
                    <td class="text-end">
                        <IconButton v-if="can('users.manage')" :href="route('users.edit', user.id)" name="edit" :label="t('actions.edit')" />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <Pagination :paginator="users" />
</template>
