<script setup>
import {
    Activity, Archive, BarChart3, Bell, CalendarDays, ChevronDown, CircleUser, Columns3, Database,
    Download, Eye, FileText, Filter, Languages, Layers, LayoutDashboard, ListOrdered,
    LogOut, Moon, MoreHorizontal, PanelLeft, Pencil, Plus, Printer, RefreshCw, Repeat,
    Search, Settings, Shield, SlidersHorizontal, Sun, Trash2, UserRound, Users, Wallet, X,
} from 'lucide-vue-next';

const icons = {
    activity: Activity, archive: Archive, reports: BarChart3, notifications: Bell, bell: Bell,
    calendar: CalendarDays, chevron: ChevronDown, profile: CircleUser, columns: Columns3, backups: Database,
    download: Download, view: Eye, invoices: FileText, filter: Filter, languages: Languages,
    plans: Layers, dashboard: LayoutDashboard, installments: ListOrdered, logout: LogOut,
    moon: Moon, more: MoreHorizontal, menu: PanelLeft, edit: Pencil, plus: Plus, print: Printer,
    refresh: RefreshCw, subscriptions: Repeat, search: Search, settings: Settings, roles: Shield,
    sun: Sun, trash: Trash2, users: UserRound, customers: Users, payments: Wallet, close: X,
    adjustments: SlidersHorizontal,
};

defineProps({
    name: { type: String, required: true },
    size: { type: Number, default: 16 },
});
</script>

<template>
    <component :is="icons[name]" :size="size" :stroke-width="1.75" aria-hidden="true" />
</template>
