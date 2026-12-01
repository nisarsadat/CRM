import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function useI18n() {
    const page = usePage();

    function t(key, replace = {}) {
        let line = page.props.i18n?.messages?.[key] ?? key;
        Object.entries(replace).forEach(([name, value]) => {
            line = line.replaceAll(`:${name}`, String(value ?? ''));
        });
        return line;
    }

    return {
        t,
        locale: computed(() => page.props.i18n?.locale || 'en'),
        dir: computed(() => page.props.i18n?.dir || 'ltr'),
    };
}

export function can(permission) {
    const permissions = usePage().props.auth?.user?.permissions || [];
    return permissions.includes('*') || permissions.includes(permission);
}

export function money(value) {
    const amount = Number(value || 0);
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number.isFinite(amount) ? amount : 0);
}

export function applyTheme(theme) {
    const dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem('crm-theme', theme);
}

export function syncDocument(locale, dir) {
    document.documentElement.lang = locale;
    document.documentElement.dir = dir;
}

export function visitLocale(locale) {
    router.post(route('locale.update'), { locale }, { preserveScroll: true });
}
