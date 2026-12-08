<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps<{ paths: { id: number; title: string; description: string | null }[] }>();
const page = usePage<{ canManageLearningContent: boolean }>();
</script>

<template>
    <Head title="Lernen" />
    <main class="mx-auto w-full max-w-4xl space-y-5 p-6">
        <h1 class="text-3xl font-semibold">Lernen</h1>
        <Link v-if="page.props.canManageLearningContent" href="/admin/study-paths" class="underline">Lernstruktur bearbeiten</Link>
        <p v-if="!paths.length" class="text-muted-foreground">Für deine aktuelle Vertiefung sind noch keine Lernpfade freigegeben.</p>
        <ul v-else class="grid gap-3 sm:grid-cols-2">
            <li v-for="path in paths" :key="path.id" class="rounded-xl border bg-card p-5">
                <Link :href="'/learn/path/' + path.id" class="font-semibold underline">{{ path.title }}</Link>
                <p v-if="path.description" class="mt-2 text-sm text-muted-foreground">{{ path.description }}</p>
            </li>
        </ul>
    </main>
</template>
