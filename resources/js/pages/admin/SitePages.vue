<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    pages: { data: { id: number; slug: string; title: string; kind: string; published: boolean; visibility: number }[]; prev_page_url: string | null; next_page_url: string | null };
}>();
defineOptions({ layout: { breadcrumbs: [{ title: 'Webseiten', href: '/admin/site-pages' }] } });

const levels = ['Public', 'Member', 'Trainer', 'Admin'];
const role = useForm({ email: '', enabled: false });
const loadedEmail = ref('');
const message = ref('');
async function inspectTrainer() {
    loadedEmail.value = '';
    message.value = '';
    try {
        const response = await fetch('/admin/site-pages/trainer?email=' + encodeURIComponent(role.email), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        const data = await response.json();
        if (!data.found) {
            message.value = 'Konto nicht gefunden.';
            return;
        }
        loadedEmail.value = role.email;
        role.enabled = data.enabled;
    } catch {
        message.value = 'Das Konto konnte nicht geprüft werden.';
    }
}
</script>

<template>
    <Head title="Webseiten" />
    <main class="mx-auto w-full max-w-5xl space-y-6 p-6 sm:p-10">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-semibold">Webseiten</h1>
            <Link href="/admin/site-pages/create" class="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground">Seite erstellen</Link>
        </header>
        <p v-if="!pages.data.length" class="text-sm text-muted-foreground">Es sind noch keine Webseiten angelegt.</p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="entry in pages.data" :key="entry.id">
                <Link :href="'/admin/site-pages/' + entry.id + '/edit'" class="block space-y-1 p-4 hover:bg-muted">
                    <p class="font-medium">{{ entry.title }}</p>
                    <p class="text-sm text-muted-foreground">{{ entry.slug === 'startseite' ? 'Startseite · ' : '' }}{{ entry.kind === 'collection' ? 'Sammelseite' : 'Inhaltsseite' }} · {{ levels[entry.visibility] }} · {{ entry.published ? 'Veröffentlicht' : 'Entwurf' }}</p>
                </Link>
            </li>
        </ul>
        <nav v-if="pages.prev_page_url || pages.next_page_url" class="flex gap-4 text-sm">
            <Link v-if="pages.prev_page_url" :href="pages.prev_page_url" class="underline">Zurück</Link>
            <Link v-if="pages.next_page_url" :href="pages.next_page_url" class="underline">Weiter</Link>
        </nav>

        <details class="rounded-xl border bg-card p-4">
            <summary class="cursor-pointer font-medium">Trainerberechtigung verwalten</summary>
            <form class="mt-4 space-y-3" @submit.prevent="role.patch('/admin/site-pages/trainer')">
                <label class="block text-sm">E-Mail-Adresse des Kontos
                    <input v-model="role.email" type="email" required class="block w-full rounded-md border bg-background p-2" />
                </label>
                <button type="button" class="rounded-md border px-3 py-2 text-sm" @click="inspectTrainer">Konto prüfen</button>
                <label v-if="loadedEmail === role.email && loadedEmail" class="flex items-center gap-2 text-sm">
                    <input v-model="role.enabled" type="checkbox" /> Trainerberechtigung
                </label>
                <p v-if="message || role.errors.email" role="status" class="text-sm">{{ message || role.errors.email }}</p>
                <button type="submit" class="block rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground disabled:opacity-40"
                        :disabled="!loadedEmail || loadedEmail !== role.email || role.processing">Berechtigung speichern</button>
            </form>
        </details>
    </main>
</template>
