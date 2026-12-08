<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import RichTextContent from '@/components/RichTextContent.vue';
import SiteNavigation from '@/components/SiteNavigation.vue';

defineProps<{
    page: { title: string; body: string | null; body_html: string | null };
    entries: { title: string; body: string | null; body_html: string | null }[];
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
            <RichTextContent class="max-w-3xl" :html="page.body_html" :text="page.body" />
        </header>
        <article v-for="(entry, index) in entries" :key="index" class="space-y-3 rounded-xl border bg-card p-6">
            <h2 class="text-xl font-semibold">{{ entry.title }}</h2>
            <RichTextContent :html="entry.body_html" :text="entry.body" />
        </article>
    </main>
</template>
