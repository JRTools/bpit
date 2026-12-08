<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SiteNavigation from '@/components/SiteNavigation.vue';

defineProps<{
    page: { title: string; body: string | null };
    entries: { title: string; body: string | null }[];
}>();
</script>

<template>
    <Head :title="page.title" />
    <header class="border-b bg-card">
        <div class="mx-auto max-w-5xl px-6 py-5"><SiteNavigation /></div>
    </header>
    <main class="mx-auto max-w-5xl space-y-8 px-6 py-12">
        <header class="space-y-4">
            <h1 class="text-4xl font-semibold tracking-tight">{{ page.title }}</h1>
            <p v-if="page.body" class="max-w-3xl whitespace-pre-wrap leading-relaxed">{{ page.body }}</p>
        </header>
        <article v-for="(entry, index) in entries" :key="index" class="space-y-3 rounded-xl border bg-card p-6">
            <h2 class="text-xl font-semibold">{{ entry.title }}</h2>
            <p v-if="entry.body" class="whitespace-pre-wrap leading-relaxed">{{ entry.body }}</p>
        </article>
    </main>
</template>
