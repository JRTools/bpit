<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RichTextContent from '@/components/RichTextContent.vue';
import SiteNavigation from '@/components/SiteNavigation.vue';

defineProps<{ overview?: { title: string; body: string | null; body_html: string | null } | null }>();
</script>

<template>
    <Head title="BPIT Lernplattform" />
    <header class="mx-auto max-w-5xl px-6 pt-5"><SiteNavigation /></header>
    <main class="mx-auto max-w-3xl px-6">
        <section class="flex flex-col justify-center gap-6"
                 :class="overview ? 'pt-20 pb-12 sm:pt-28 sm:pb-16' : 'min-h-[85vh] py-16'">
            <h1 class="text-5xl font-semibold tracking-tight">Bachelor Professional in IT</h1>
            <p class="max-w-xl text-lg text-muted-foreground">
                Bereite dich mit Fallaufgaben auf die IHK-Prüfung vor und setze deinen Lernpfad jederzeit fort.
            </p>
            <div class="flex flex-wrap gap-3">
                <Link href="/dashboard" class="rounded-md bg-primary px-4 py-2 text-primary-foreground">Zum Lernpfad</Link>
                <Link href="/register" class="rounded-md border px-4 py-2">Konto erstellen</Link>
            </div>
        </section>
        <section v-if="overview" class="space-y-5 border-t pt-8 pb-16" aria-labelledby="home-overview">
            <h2 id="home-overview" class="text-2xl font-semibold">{{ overview.title }}</h2>
            <RichTextContent :html="overview.body_html" :text="overview.body" />
        </section>
    </main>
</template>
