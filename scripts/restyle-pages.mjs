import fs from 'fs';
import path from 'path';

const roots = ['resources/js/Pages', 'resources/js/Layouts'].map((dir) => path.resolve(dir));
const pairs = [
    ['class="mt-1 w-full rounded-lg border px-3 py-2 dark:border-slate-700 dark:bg-slate-950"', 'class="ui-control mt-1"'],
    ['class="mt-2 w-full rounded-lg border px-3 py-2 dark:border-slate-700 dark:bg-slate-950"', 'class="ui-control mt-2"'],
    ['class="w-full rounded-lg border px-3 py-2 dark:border-slate-700 dark:bg-slate-950"', 'class="ui-control"'],
    ['class="rounded-lg border px-3 py-2 md:col-span-2 dark:border-slate-700 dark:bg-slate-950"', 'class="ui-control md:col-span-2"'],
    ['class="rounded-lg border px-3 py-2 dark:border-slate-700 dark:bg-slate-950"', 'class="ui-control"'],
    ['class="mt-1 block rounded-lg border px-3 py-2 dark:border-slate-700 dark:bg-slate-950"', 'class="ui-control mt-1"'],
    ['class="w-full rounded-lg bg-emerald-600 py-2 font-medium text-white disabled:opacity-60"', 'class="ui-btn ui-btn-primary w-full"'],
    ['class="w-full rounded-lg bg-emerald-600 py-2 text-white"', 'class="ui-btn ui-btn-primary w-full"'],
    ['class="rounded-lg bg-emerald-600 px-4 py-2 text-white"', 'class="ui-btn ui-btn-primary"'],
    ['class="rounded-lg bg-emerald-600 px-3 py-2 text-sm text-white"', 'class="ui-btn ui-btn-primary"'],
    ['class="rounded-lg bg-emerald-600 px-3 py-2 text-white"', 'class="ui-btn ui-btn-primary"'],
    ['class="rounded-lg bg-emerald-600 px-3 py-2 text-white md:col-span-3"', 'class="ui-btn ui-btn-primary md:col-span-3"'],
    ['class="rounded-lg border px-4 py-2 dark:border-slate-700"', 'class="ui-btn"'],
    ['class="rounded-lg border px-3 py-2 text-sm dark:border-slate-700"', 'class="ui-btn"'],
    ['class="rounded-lg border px-3 py-2 dark:border-slate-700"', 'class="ui-btn"'],
    ['class="rounded-lg bg-red-600 px-3 py-2 text-sm text-white"', 'class="ui-btn ui-btn-danger"'],
    ['class="rounded-lg bg-red-600 px-3 py-2 text-white"', 'class="ui-btn ui-btn-danger"'],
    ['class="mt-2 rounded-lg bg-red-600 px-3 py-2 text-white"', 'class="ui-btn ui-btn-danger mt-2"'],
    ['class="rounded-lg bg-orange-600 px-3 py-2 text-sm text-white"', 'class="ui-btn"'],
    ['class="rounded-lg bg-orange-600 px-3 py-2 text-white"', 'class="ui-btn"'],
    ['class="rounded-lg border border-red-300 px-3 py-2 text-sm text-red-700"', 'class="ui-btn ui-btn-danger"'],
    ['class="rounded-lg border border-red-300 px-3 py-2 text-red-700"', 'class="ui-btn ui-btn-danger"'],
    ['class="rounded-lg border border-orange-300 px-3 py-2 text-sm text-orange-700"', 'class="ui-btn"'],
    ['class="rounded-lg border border-orange-300 px-3 py-2 text-orange-700"', 'class="ui-btn"'],
    ['class="mx-auto max-w-3xl space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mx-auto max-w-3xl space-y-4 p-5"'],
    ['class="mx-auto max-w-3xl space-y-4 rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mx-auto max-w-3xl space-y-4 p-5"'],
    ['class="mx-auto max-w-4xl space-y-4 rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mx-auto max-w-4xl space-y-4 p-5"'],
    ['class="mx-auto max-w-xl space-y-4 rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mx-auto max-w-xl space-y-4 p-5"'],
    ['class="mx-auto grid max-w-3xl gap-4 rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mx-auto grid max-w-3xl gap-4 p-5"'],
    ['class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel p-4"'],
    ['class="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel p-4"'],
    ['class="rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel p-5"'],
    ['class="rounded-xl border bg-white p-4 text-sm dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel p-4 text-sm"'],
    ['class="max-w-xl rounded-xl border bg-white p-5 text-sm dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel max-w-xl p-5 text-sm"'],
    ['class="mt-4 max-w-xl rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950"', 'class="ui-panel mt-4 max-w-xl border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950"'],
    ['class="mt-4 grid gap-3 rounded-xl border bg-white p-4 md:grid-cols-3 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mt-4 grid gap-3 p-4 md:grid-cols-3"'],
    ['class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950"', 'class="ui-panel mt-4 border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950"'],
    ['class="mt-4 rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mt-4 p-4"'],
    ['class="mt-6 rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mt-6 p-4"'],
    ['class="mb-4 rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel mb-4 p-4"'],
    ['class="grid gap-3 rounded-xl border bg-white p-4 md:grid-cols-2 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel grid gap-3 p-4 md:grid-cols-2"'],
    ['class="grid gap-3 rounded-xl border bg-white p-4 md:grid-cols-3 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel grid gap-3 p-4 md:grid-cols-3"'],
    ['class="overflow-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"', 'class="ui-table-wrap"'],
    ['class="overflow-auto rounded-xl border bg-white dark:border-slate-800 dark:bg-slate-900"', 'class="ui-table-wrap"'],
    ['class="rounded-xl border bg-white dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel overflow-hidden"'],
    ['class="min-w-full text-sm"', 'class="ui-table"'],
    ['class="sticky top-0 bg-slate-50 text-start dark:bg-slate-800"', ''],
    ['class="sticky top-0 bg-slate-50 dark:bg-slate-800"', ''],
    ['class="px-3 py-3 text-start"', ''],
    ['class="px-3 py-3 font-medium"', ''],
    ['class="px-3 py-3"', ''],
    ['class="border-t dark:border-slate-800"', ''],
    ['class="font-medium text-emerald-700"', 'class="font-medium"'],
    ['class="text-emerald-700"', 'class="font-medium"'],
    ['class="text-sm text-emerald-700"', 'class="text-sm font-medium"'],
    ['class="mt-4 text-sm text-emerald-700"', 'class="mt-4 text-sm font-medium"'],
    ['class="mt-2 text-sm text-emerald-700"', 'class="mt-2 text-sm font-medium"'],
    ['class="ms-3 text-sm text-emerald-700"', 'class="ms-3 text-sm font-medium"'],
    ['class="block text-center text-sm text-emerald-700"', 'class="block text-center text-sm"'],
    ['class="text-sm text-slate-500"', 'class="ui-muted text-sm"'],
    ['class="text-xs text-slate-500"', 'class="ui-muted text-xs"'],
    ['class="mt-1 block text-slate-500"', 'class="ui-muted mt-1 block text-sm"'],
    ['class="mt-2 whitespace-pre-wrap text-slate-500"', 'class="ui-muted mt-2 whitespace-pre-wrap"'],
    ['class="text-sm text-slate-500 md:col-span-3"', 'class="ui-muted text-sm md:col-span-3"'],
    ['class="text-2xl font-semibold"', 'class="ui-title"'],
    ['class="mt-1 text-2xl font-semibold"', 'class="ui-title mt-1"'],
    ['class="rounded-md border px-3 py-1 disabled:opacity-40 dark:border-slate-700"', 'class="ui-btn h-8 px-2.5"'],
    ["link.active ? 'bg-emerald-600 text-white' : ''", "link.active ? 'ui-btn-primary' : ''"],
    ['class="rounded-lg bg-slate-50 p-3 text-sm dark:bg-slate-800"', 'class="rounded-md bg-zinc-100 p-3 text-sm dark:bg-zinc-900"'],
    ['class="grid h-16 w-16 place-items-center rounded-xl bg-emerald-100 font-semibold text-emerald-800"', 'class="grid h-12 w-12 place-items-center rounded-lg bg-zinc-100 text-sm font-semibold dark:bg-zinc-800"'],
    ['class="mb-4 rounded-lg border border-orange-200 bg-orange-50 p-3 text-sm dark:border-orange-900 dark:bg-orange-950"', 'class="ui-panel mb-4 border-amber-200 bg-amber-50 p-3 text-sm dark:border-amber-900 dark:bg-amber-950"'],
    ['class="grid gap-2 rounded-xl border bg-white p-4 md:grid-cols-3 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel grid gap-2 p-4 md:grid-cols-3"'],
    ['class="flex items-center justify-between rounded-lg border bg-white px-4 py-3 text-sm dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel flex items-center justify-between px-4 py-3 text-sm"'],
    ['class="block rounded-xl border bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900"', 'class="ui-panel block px-4 py-3"'],
    ['class="rounded-lg border p-3 dark:border-slate-700"', 'class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800"'],
    ['colors: [\'#059669\']', "colors: ['#4f46e5']"],
    ['colors: [\'#2563eb\']', "colors: ['#71717a']"],
    ["colors: ['#059669', '#2563eb', '#d97706', '#7c3aed']", "colors: ['#4f46e5', '#a1a1aa', '#d4d4d8', '#52525b']"],
    ["colors: ['#059669']", "colors: ['#4f46e5']"],
];

function walk(dir, files = []) {
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        const full = path.join(dir, entry.name);
        if (entry.isDirectory()) walk(full, files);
        else if (entry.name.endsWith('.vue')) files.push(full);
    }
    return files;
}

let changed = 0;
for (const file of roots.flatMap((dir) => walk(dir))) {
    let text = fs.readFileSync(file, 'utf8');
    const original = text;
    for (const [from, to] of pairs) text = text.split(from).join(to);
    text = text
        .replaceAll('emerald-600', 'zinc-900')
        .replaceAll('emerald-700', 'zinc-900')
        .replaceAll('emerald-800', 'zinc-700')
        .replaceAll('emerald-400', 'zinc-300')
        .replaceAll('emerald-100', 'zinc-100')
        .replaceAll('slate-', 'zinc-');
    text = text.replaceAll(' class=""', '').replaceAll(' class=\'\'', '');
    if (text !== original) {
        fs.writeFileSync(file, text);
        changed += 1;
    }
}
console.log(`updated ${changed} files`);
