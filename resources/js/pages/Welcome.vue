<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import SiteNavigation from '@/components/SiteNavigation.vue';
</script>

<template>
    <Head title="BPIT Lernplattform" />
    <header class="mx-auto max-w-5xl px-6 pt-5"><SiteNavigation /></header>
    <main class="mx-auto flex min-h-[85vh] max-w-3xl flex-col justify-center gap-6 px-6 py-16">
        <h1 class="text-5xl font-semibold tracking-tight">Bachelor Professional in IT</h1>
        <p class="max-w-xl text-lg text-muted-foreground">
            Bereite dich mit Fallaufgaben auf die IHK-Prüfung vor und setze deinen Lernpfad jederzeit fort.
        </p>
        <div class="flex flex-wrap gap-3">
            <Link href="/dashboard" class="rounded-md bg-primary px-4 py-2 text-primary-foreground">Zum Lernpfad</Link>
            <Link href="/register" class="rounded-md border px-4 py-2">Konto erstellen</Link>
        </div>
    </main>
</template>
