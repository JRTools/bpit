<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

export type Account = { id: number; name: string; email: string; role: 'member' | 'trainer' | 'admin'; verified: boolean; must_change_password: boolean };
const props = defineProps<{
    search: string;
    users: { data: Account[]; prev_page_url: string | null; next_page_url: string | null; total: number };
}>();
defineOptions({ layout: { breadcrumbs: [{ title: 'Nutzerverwaltung', href: '/admin/users' }] } });

const query = ref(props.search);
const roles = { member: 'Mitglied', trainer: 'Trainer', admin: 'Admin' };

function search() {
    router.get('/admin/users', query.value.trim() ? { q: query.value.trim() } : {});
}
</script>

<template>
    <Head title="Nutzerverwaltung" />
    <main class="mx-auto w-full max-w-5xl space-y-6 p-6 sm:p-10">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-semibold">Nutzerverwaltung</h1>
            <Link href="/admin/users/create" class="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground">Konto anlegen</Link>
        </header>
        <form class="flex flex-wrap gap-2" @submit.prevent="search">
            <input v-model="query" aria-label="Name oder E-Mail suchen" placeholder="Name oder E-Mail" maxlength="100" class="min-w-0 grow rounded-md border bg-background p-2" />
            <button type="submit" class="rounded-md border px-3 py-2 text-sm">Suchen</button>
        </form>
        <p v-if="!users.data.length" class="text-sm text-muted-foreground">Keine passenden Konten gefunden.</p>
        <div v-else class="overflow-auto rounded-xl border bg-card">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">{{ users.total }} Konten</caption>
                <thead class="border-b bg-muted">
                    <tr><th scope="col" class="p-3">Konto</th><th scope="col" class="p-3">Rolle</th><th scope="col" class="p-3">E-Mail</th></tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="user in users.data" :key="user.id">
                        <td class="p-3">
                            <Link :href="'/admin/users/' + user.id + '/edit'" class="font-medium underline underline-offset-4">{{ user.name }}</Link>
                            <span class="block text-muted-foreground">{{ user.email }}</span>
                        </td>
                        <td class="p-3">{{ roles[user.role] }}</td>
                        <td class="p-3">
                            {{ user.verified ? 'Bestätigt' : 'Offen' }}
                            <span v-if="user.must_change_password" class="block text-muted-foreground">Passwortwechsel ausstehend</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <nav v-if="users.prev_page_url || users.next_page_url" aria-label="Seiten" class="flex gap-4 text-sm">
            <Link v-if="users.prev_page_url" :href="users.prev_page_url" class="underline">Zurück</Link>
            <Link v-if="users.next_page_url" :href="users.next_page_url" class="underline">Weiter</Link>
        </nav>
    </main>
</template>
