<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{ paths: { id: number; title: string; track: string | null; published: boolean }[]; tracks: Record<string, string> }>();
</script>

<template>
    <Head title="Lernstruktur verwalten" />
    <main class="mx-auto w-full max-w-4xl space-y-5 p-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-semibold">Lernstruktur verwalten</h1>
            <Link href="/admin/study-paths/create" class="rounded-md bg-primary px-4 py-2 text-primary-foreground">Lernpfad anlegen</Link>
        </header>
        <p v-if="!paths.length" class="text-muted-foreground">Es gibt noch keine Lernpfade.</p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="path in paths" :key="path.id" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <p class="font-semibold">{{ path.title }}</p>
                    <p class="text-sm text-muted-foreground">{{ path.track ? tracks[path.track] : 'Alle Vertiefungen' }} · {{ path.published ? 'Freigegeben' : 'Entwurf' }}</p>
                </div>
                <Link :href="'/admin/study-paths/' + path.id + '/edit'" class="underline">Bearbeiten</Link>
            </li>
        </ul>
    </main>
</template>
