<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import { applyTheme, can, syncDocument, useI18n, visitLocale } from '@/composables/useCrm';

const page = usePage();
const { t, locale, dir } = useI18n();
const collapsed = ref(false);
const mobile = ref(false);
const query = ref('');
const results = ref(null);
const menus = ref({ notes: false, user: false });
const loading = ref(false);
const toast = ref(null);
const groupsOpen = ref({});
let timer;
let toastTimer;
let removeStart;
let removeFinish;

const sections = [
    { id: 'overview', items: [['dashboard', 'dashboard.view', 'dashboard']] },
    { id: 'crm', items: [['customers', 'customers.view', 'customers.index'], ['plans', 'plans.view', 'plans.index'], ['subscriptions', 'subscriptions.view', 'subscriptions.index'], ['calendar', 'subscriptions.view', 'subscriptions.calendar']] },
    { id: 'billing', items: [['invoices', 'invoices.view', 'invoices.index'], ['payments', 'payments.view', 'payments.index'], ['installments', 'installments.view', 'installments.index']] },
    { id: 'insights', items: [['reports', 'reports.view', 'reports.index'], ['notifications', 'notifications.view', 'notifications.index']] },
    { id: 'admin', items: [['users', 'users.view', 'users.index'], ['roles', 'roles.view', 'roles.index'], ['activity', 'activity.view', 'activity.index'], ['settings', 'settings.manage', 'settings.edit'], ['backups', 'backups.manage', 'backups.index']] },
];

watch([locale, dir], () => syncDocument(locale.value, dir.value), { immediate: true });
watch(() => page.props.flash, (flash) => {
    if (flash?.success) showToast(flash.success, 'ok');
    if (flash?.error) showToast(flash.error, 'err');
}, { immediate: true });

onMounted(() => {
    collapsed.value = localStorage.getItem('crm-sidebar') === '1';
    try { groupsOpen.value = JSON.parse(localStorage.getItem('crm-nav-groups') || '{}'); } catch { groupsOpen.value = {}; }
    applyTheme(page.props.auth.user?.theme || localStorage.getItem('crm-theme') || 'system');
    removeStart = router.on('start', () => { loading.value = true; });
    removeFinish = router.on('finish', () => { loading.value = false; });
});
onUnmounted(() => { removeStart?.(); removeFinish?.(); });

const navigation = computed(() => sections.map((section) => ({
    ...section,
    label: t('nav.groups.' + section.id),
    items: section.items
        .filter(([, permission]) => can(permission))
        .map(([key, , name]) => ({ key, href: route(name), label: t('nav.' + key) })),
})).filter((section) => section.items.length));

const compact = computed(() => collapsed.value && !mobile.value);

function showToast(message, tone) {
    toast.value = { message, tone };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.value = null; }, 4200);
}

function toggleSidebar() {
    collapsed.value = !collapsed.value;
    localStorage.setItem('crm-sidebar', collapsed.value ? '1' : '0');
}

function toggleNav() {
    if (window.matchMedia('(max-width: 1023px)').matches) mobile.value = !mobile.value;
    else toggleSidebar();
}

function toggleGroup(id) {
    groupsOpen.value = { ...groupsOpen.value, [id]: !isOpen(id) };
    localStorage.setItem('crm-nav-groups', JSON.stringify(groupsOpen.value));
}

function isOpen(id) {
    const containsCurrent = navigation.value.find((section) => section.id === id)?.items.some((item) => active(item));
    if (groupsOpen.value[id] === undefined) return containsCurrent || id === 'overview';
    return groupsOpen.value[id] || containsCurrent;
}

function active(item) {
    const current = page.url.split('?')[0];
    if (item.key === 'calendar') return current.startsWith('/subscriptions/calendar');
    if (item.key === 'subscriptions') return current.startsWith('/subscriptions') && !current.startsWith('/subscriptions/calendar');
    if (item.key === 'activity') return current.startsWith('/activity');
    const path = new URL(item.href, window.location.origin).pathname;
    if (path === '/dashboard') return current === '/dashboard';
    return current === path || current.startsWith(path + '/');
}

function search() {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        if (query.value.trim().length < 2) {
            results.value = null;
            return;
        }
        const response = await fetch(`${route('search')}?q=${encodeURIComponent(query.value)}`, { headers: { Accept: 'application/json' } });
        results.value = await response.json();
    }, 250);
}

function theme(value) {
    applyTheme(value);
    router.post(route('profile.theme'), { theme: value }, { preserveScroll: true, preserveState: true });
}

function toggleTheme() {
    theme(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
}

function logout() {
    router.post(route('logout'));
}

const initial = computed(() => (page.props.auth.user?.name || 'U').slice(0, 1));
</script>

<template>
    <div class="min-h-screen">
        <div v-if="mobile" class="no-print fixed inset-0 z-30 bg-zinc-950/40 lg:hidden" @click="mobile = false" />
        <aside
            class="nav-drawer no-print fixed inset-y-0 start-0 z-50 flex w-60 flex-col border-e border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300"
            :class="[compact ? 'lg:w-14' : 'lg:w-60', mobile ? 'is-open' : '']"
        >
            <div class="flex h-14 items-center gap-2 px-3">
                <img v-if="page.props.company.logo" :src="page.props.company.logo" alt="" class="h-7 w-7 rounded-md object-cover" />
                <span v-else class="grid h-7 w-7 shrink-0 place-items-center rounded-md bg-zinc-900 text-xs font-semibold text-white dark:bg-zinc-100 dark:text-zinc-900">{{ page.props.company.name.slice(0, 1) }}</span>
                <span v-if="!compact" class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-50">{{ page.props.company.name }}</span>
            </div>
            <nav class="nav-scroll flex-1 px-2 pb-3">
                <section v-for="section in navigation" :key="section.id" class="mb-1">
                    <button
                        v-if="!compact"
                        type="button"
                        class="flex w-full items-center justify-between px-2 py-1.5 text-[11px] font-medium uppercase tracking-wide text-zinc-400"
                        @click="toggleGroup(section.id)"
                    >
                        {{ section.label }}
                        <Icon name="chevron" :size="12" class="text-zinc-400" :class="isOpen(section.id) ? '' : 'ltr:-rotate-90 rtl:rotate-90'" />
                    </button>
                    <div v-show="compact || isOpen(section.id)" class="space-y-0.5">
                        <Link
                            v-for="item in section.items"
                            :key="item.key"
                            :href="item.href"
                            class="tip tip-side flex h-8 items-center gap-2 rounded-md px-2 text-sm"
                            :class="active(item) ? 'bg-white text-zinc-900 shadow-none ring-1 ring-zinc-200 dark:bg-zinc-900 dark:text-zinc-50 dark:ring-zinc-800' : 'hover:bg-zinc-200/70 dark:hover:bg-zinc-900'"
                            :data-tip="compact ? item.label : null"
                            :aria-label="item.label"
                            @click="mobile = false"
                        >
                            <Icon :name="item.key" :size="16" />
                            <span v-if="!compact" class="truncate">{{ item.label }}</span>
                        </Link>
                    </div>
                </section>
            </nav>
            <div class="relative border-t border-zinc-200 p-2 dark:border-zinc-800">
                <button type="button" class="flex w-full items-center gap-2 rounded-md px-1.5 py-1.5 text-start hover:bg-zinc-200/70 dark:hover:bg-zinc-900" @click="menus.user = !menus.user">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-zinc-200 text-xs font-medium dark:bg-zinc-800">{{ initial }}</span>
                    <span v-if="!compact" class="min-w-0">
                        <span class="block truncate text-sm font-medium text-zinc-900 dark:text-zinc-50">{{ page.props.auth.user.name }}</span>
                        <span class="block truncate text-xs text-zinc-500">{{ page.props.auth.user.role }}</span>
                    </span>
                </button>
                <div v-if="menus.user" class="ui-panel absolute inset-x-2 bottom-14 z-30 p-1">
                    <Link :href="route('profile.edit')" class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-900" @click="menus.user = false">
                        <Icon name="profile" /> {{ t('nav.profile') }}
                    </Link>
                    <button class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-start text-sm hover:bg-zinc-100 dark:hover:bg-zinc-900" type="button" @click="logout">
                        <Icon name="logout" /> {{ t('actions.logout') }}
                    </button>
                </div>
            </div>
        </aside>

        <div :class="compact ? 'lg:ps-14' : 'lg:ps-60'">
            <header class="no-print sticky top-0 z-40 flex h-14 items-center gap-2 border-b border-zinc-200 bg-white/90 px-3 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/90">
                <button class="ui-icon-btn tip" type="button" :data-tip="t('actions.menu')" :aria-label="t('actions.menu')" @click="toggleNav">
                    <Icon name="menu" />
                </button>
                <div class="relative min-w-0 flex-1">
                    <Icon name="search" class="pointer-events-none absolute start-2.5 top-2 text-zinc-400" />
                    <input v-model="query" class="ui-control ps-8" :placeholder="t('nav.search')" @input="search" @focus="search" />
                    <div v-if="results" class="ui-panel absolute z-30 mt-1 w-full p-1">
                        <div v-for="group in ['customers', 'invoices', 'payments']" :key="group">
                            <p v-if="results[group]?.length" class="px-2 pt-2 text-[11px] uppercase tracking-wide text-zinc-400">{{ t('nav.' + group) }}</p>
                            <Link v-for="item in results[group]" :key="group + item.id" :href="item.href" class="block rounded-md px-2 py-1.5 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-900" @click="results = null">{{ item.label }}</Link>
                        </div>
                    </div>
                </div>
                <div class="relative">
                    <button class="ui-icon-btn tip" type="button" :data-tip="t('nav.notifications')" :aria-label="t('nav.notifications')" @click="menus.notes = !menus.notes">
                        <Icon name="bell" />
                        <span v-if="page.props.notifications.unread" class="absolute end-1 top-1 h-1.5 w-1.5 rounded-full bg-red-500" />
                    </button>
                    <div v-if="menus.notes" class="ui-panel absolute end-0 top-10 z-30 w-80 p-1">
                        <div class="flex items-center justify-between px-2 py-1.5">
                            <strong class="text-sm">{{ t('nav.notifications') }}</strong>
                            <button class="text-xs text-zinc-500 hover:text-zinc-900" type="button" @click="router.post(route('notifications.read-all'))">{{ t('actions.read_all') }}</button>
                        </div>
                        <Link v-for="item in page.props.notifications.recent" :key="item.id" :href="route('notifications.read', item.id)" method="post" class="block rounded-md px-2 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-900" :class="item.read ? 'opacity-60' : ''">
                            <span class="font-medium">{{ item.title }}</span>
                            <span class="mt-0.5 block text-xs text-zinc-500">{{ item.body }}</span>
                        </Link>
                        <Link :href="route('notifications.index')" class="block px-2 py-2 text-center text-sm text-zinc-600">{{ t('actions.view_all') }}</Link>
                    </div>
                </div>
                <label class="ui-icon-btn tip relative" :data-tip="t('fields.language')" :aria-label="t('fields.language')">
                    <Icon name="languages" />
                    <select class="absolute inset-0 cursor-pointer opacity-0" :value="locale" :aria-label="t('fields.language')" @change="visitLocale($event.target.value)">
                        <option value="en">{{ t('languages.en') }}</option>
                        <option value="fa">{{ t('languages.fa') }}</option>
                        <option value="ps">{{ t('languages.ps') }}</option>
                    </select>
                </label>
                <button class="ui-icon-btn tip" type="button" :data-tip="t('actions.theme')" :aria-label="t('actions.theme')" @click="toggleTheme">
                    <Icon :name="page.props.auth.user?.theme === 'dark' ? 'moon' : 'sun'" />
                </button>
            </header>
            <div v-if="loading" class="no-print h-0.5 overflow-hidden bg-zinc-100 dark:bg-zinc-900"><div class="h-full w-1/3 animate-pulse bg-zinc-900 dark:bg-zinc-100" /></div>
            <main class="px-4 py-5 lg:px-6">
                <slot />
            </main>
        </div>
        <div v-if="toast" class="no-print fixed bottom-4 start-1/2 z-50 -translate-x-1/2 rounded-lg bg-zinc-900 px-3 py-2 text-sm text-white rtl:translate-x-1/2 dark:bg-zinc-100 dark:text-zinc-900" role="status">
            {{ toast.message }}
        </div>
    </div>
</template>
