<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    exercises: {
        data: { id: string; title: string; area: string; examArea: string | null; published: boolean }[];
        prev_page_url: string | null;
        next_page_url: string | null;
        current_page: number;
        last_page: number;
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Inhalte prüfen', href: '/admin/learning-content' }] },
});
</script>

<template>
    <Head title="Inhalte prüfen" />
    <main class="mx-auto w-full max-w-5xl space-y-6 p-6 sm:p-10">
        <header class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-3xl font-semibold tracking-tight">Lerninhalte</h1>
                <Link href="/admin/learning-content/create" class="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground">Einheit erstellen</Link>
            </div>
            <p class="text-muted-foreground">Öffne eine Lerneinheit zur Vorschau und Freigabe. Entwürfe stehen zuerst.</p>
        </header>

        <p v-if="exercises.data.length === 0" class="rounded-xl border p-5 text-muted-foreground">
            Es sind keine Lerneinheiten vorhanden.
        </p>
        <ul v-else class="divide-y overflow-hidden rounded-xl border bg-card">
            <li v-for="unit in exercises.data" :key="unit.id">
                <Link :href="'/admin/learning-content/' + unit.id"
                      class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-3 p-4 hover:bg-muted/60 sm:p-5">
                    <div class="min-w-0 space-y-1 wrap-anywhere">
                        <p class="font-medium">{{ unit.title }}</p>
                        <p class="text-sm text-muted-foreground">{{ unit.area }} · {{ unit.examArea ?? "Ohne Prüfungsbereich" }}</p>
                    </div>
                    <span class="justify-self-end rounded-full border px-3 py-1 text-xs whitespace-nowrap"
                          :class="unit.published ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'">
                        {{ unit.published ? 'Veröffentlicht' : 'Entwurf' }}
                    </span>
                </Link>
            </li>
        </ul>
        <nav v-if="exercises.last_page > 1" aria-label="Seiten" class="flex flex-wrap items-center gap-4 text-sm">
            <Link v-if="exercises.prev_page_url" :href="exercises.prev_page_url" class="underline">Zurück</Link>
            <span>Seite {{ exercises.current_page }} von {{ exercises.last_page }}</span>
            <Link v-if="exercises.next_page_url" :href="exercises.next_page_url" class="underline">Weiter</Link>
        </nav>
    </main>
</template>
