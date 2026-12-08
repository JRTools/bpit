<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import type { Account } from './Users.vue';

const props = defineProps<{ account: Account | null }>();
defineOptions({ layout: { breadcrumbs: [{ title: 'Nutzerverwaltung', href: '/admin/users' }] } });

const form = useForm({
    name: props.account?.name ?? '',
    email: props.account?.email ?? '',
    role: props.account?.role ?? 'member',
    verified: props.account?.verified ?? false,
});
const passwordLink = useForm<Record<string, never>>({});
const temporaryPassword = useForm({ password: '', password_confirmation: '' });

function save() {
    if (props.account) form.patch('/admin/users/' + props.account.id);
    else form.post('/admin/users');
}

function setTemporaryPassword() {
    if (props.account) temporaryPassword.put('/admin/users/' + props.account.id + '/temporary-password', {
        preserveScroll: true,
        onSuccess: () => temporaryPassword.reset(),
    });
}

function sendLink() {
    if (props.account) passwordLink.post('/admin/users/' + props.account.id + '/password-link');
}
</script>

<template>
    <Head :title="account ? 'Konto bearbeiten' : 'Konto anlegen'" />
    <main class="mx-auto w-full max-w-3xl space-y-6 p-6 sm:p-10">
        <header class="space-y-2">
            <Link href="/admin/users" class="text-sm underline">Alle Konten</Link>
            <h1 class="text-3xl font-semibold">{{ account ? 'Konto bearbeiten' : 'Konto anlegen' }}</h1>
        </header>
        <form class="space-y-4 rounded-xl border bg-card p-5" @submit.prevent="save">
            <label class="block space-y-1">Name
                <input v-model="form.name" required maxlength="255" class="block w-full rounded-md border bg-background p-2" />
            </label>
            <label class="block space-y-1">E-Mail-Adresse
                <input v-model="form.email" type="email" required maxlength="255" class="block w-full rounded-md border bg-background p-2"
                       @input="form.verified = false" />
            </label>
            <label class="block space-y-1">Rolle
                <select v-model="form.role" class="block w-full rounded-md border bg-background p-2">
                    <option value="member">Mitglied</option>
                    <option value="trainer">Trainer</option>
                    <option value="admin">Admin</option>
                </select>
            </label>
            <label class="flex items-center gap-2"><input v-model="form.verified" type="checkbox" /> E-Mail-Adresse ist bestätigt</label>
            <p v-for="error in form.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
            <p v-if="form.recentlySuccessful" role="status" class="text-sm">Konto gespeichert.</p>
            <button :disabled="form.processing" type="submit" class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-40">Konto speichern</button>
        </form>
        <section v-if="account" class="space-y-3 rounded-xl border bg-card p-5">
            <h2 class="font-semibold">Passwort</h2>
            <p class="text-sm text-muted-foreground">BPIT sendet einen Link an {{ account.email }}, über den die Person ein Passwort festlegen kann.</p>
            <button type="button" class="rounded-md border px-3 py-2 text-sm" :disabled="passwordLink.processing || form.isDirty" @click="sendLink">Passwortlink senden</button>
            <p v-for="error in passwordLink.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
            <p v-if="passwordLink.recentlySuccessful" role="status" class="text-sm">Passwortlink angefordert.</p>
        </section>
        <p v-else class="text-sm text-muted-foreground">Nach dem Speichern kannst du einen Link zur Passwortvergabe senden.</p>
        <details v-if="account" class="rounded-xl border bg-card p-5">
            <summary class="cursor-pointer font-semibold">Temporäres Passwort setzen</summary>
            <form class="mt-4 space-y-3" @submit.prevent="setTemporaryPassword">
                <p class="text-sm text-muted-foreground">
                    Das bisherige Passwort wird ersetzt. Beim nächsten Login muss die Person ein neues Passwort wählen.
                </p>
                <p v-if="account.must_change_password" class="text-sm font-medium">Ein Passwortwechsel steht aus.</p>
                <label class="block space-y-1">Temporäres Passwort
                    <input v-model="temporaryPassword.password" type="password" autocomplete="new-password" required class="block w-full rounded-md border bg-background p-2" />
                </label>
                <label class="block space-y-1">Temporäres Passwort wiederholen
                    <input v-model="temporaryPassword.password_confirmation" type="password" autocomplete="new-password" required class="block w-full rounded-md border bg-background p-2" />
                </label>
                <p v-for="error in temporaryPassword.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
                <p v-if="temporaryPassword.recentlySuccessful" role="status" class="text-sm">Temporäres Passwort gesetzt.</p>
                <button type="submit" :disabled="temporaryPassword.processing" class="rounded-md border px-3 py-2 disabled:opacity-40">Temporäres Passwort setzen</button>
            </form>
        </details>
    </main>
</template>
