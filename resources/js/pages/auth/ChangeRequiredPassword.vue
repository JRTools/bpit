<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({ current_password: '', password: '', password_confirmation: '' });
</script>

<template>
    <Head title="Passwort ändern" />
    <h1 class="text-xl font-semibold">Temporäres Passwort ändern</h1>
    <p class="text-sm text-muted-foreground">Lege ein neues Passwort fest, um BPIT weiter zu nutzen.</p>
    <form class="space-y-4" @submit.prevent="form.put('/change-required-password', { onSuccess: () => form.reset() })">
        <label class="block space-y-1">Temporäres Passwort
            <input v-model="form.current_password" type="password" autocomplete="current-password" required class="block w-full rounded-md border bg-background p-2" />
        </label>
        <label class="block space-y-1">Neues Passwort
            <input v-model="form.password" type="password" autocomplete="new-password" required class="block w-full rounded-md border bg-background p-2" />
        </label>
        <label class="block space-y-1">Neues Passwort wiederholen
            <input v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="block w-full rounded-md border bg-background p-2" />
        </label>
        <p v-for="error in form.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-40">Neues Passwort speichern</button>
            <Link href="/logout" method="post" as="button" class="text-sm underline">Abmelden</Link>
        </div>
    </form>
</template>
