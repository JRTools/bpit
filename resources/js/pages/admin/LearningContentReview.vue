<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import type { LearningExercise } from '@/components/ExerciseDraft.vue';

const props = defineProps<{
    id: string;
    area: string;
    published: boolean;
    revision: string;
    exercise: LearningExercise;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Inhalte prüfen', href: '/admin/learning-content' }] },
});

const publication = useForm({ published: props.published, revision: props.revision });

function togglePublication() {
    publication.published = !props.published;
    publication.revision = props.revision;
    publication.patch('/admin/learning-content/' + props.id + '/publication', { preserveScroll: true });
}
</script>

<template>
    <Head :title="exercise.title" />
    <main class="mx-auto w-full max-w-4xl space-y-6 p-6 sm:p-10">
        <Link href="/admin/learning-content" class="text-sm underline underline-offset-4">Alle Lerneinheiten</Link>
        <header class="space-y-3">
            <p class="text-sm text-muted-foreground">{{ area }} · {{ published ? 'Veröffentlicht' : 'Entwurf' }}</p>
            <h1 class="text-3xl font-semibold tracking-tight">{{ exercise.title }}</h1>
        </header>

        <article class="space-y-6 rounded-xl border bg-card p-5 sm:p-8">
            <section v-if="exercise.goal" class="space-y-2">
                <h2 class="font-semibold">Lernziel</h2>
                <p>{{ exercise.goal }}</p>
            </section>
            <section v-if="exercise.case" class="space-y-2">
                <h2 class="font-semibold">Fallbeschreibung</h2>
                <p class="whitespace-pre-line">{{ exercise.case }}</p>
            </section>
            <section v-if="exercise.explanation?.length" class="space-y-2">
                <h2 class="font-semibold">Erklärung</h2>
                <p v-for="(paragraph, index) in exercise.explanation" :key="index" class="whitespace-pre-line">{{ paragraph }}</p>
            </section>
            <section v-if="exercise.example" class="space-y-2">
                <h2 class="font-semibold">Beispiel</h2>
                <p class="whitespace-pre-line">{{ exercise.example }}</p>
            </section>
            <section class="space-y-2">
                <h2 class="font-semibold">Aufgabe</h2>
                <p class="whitespace-pre-line">{{ exercise.prompt }}</p>
            </section>
            <section v-if="exercise.hint" class="space-y-2">
                <h2 class="font-semibold">Hinweis</h2>
                <p class="whitespace-pre-line">{{ exercise.hint }}</p>
            </section>
            <section v-if="exercise.criteria?.length" class="space-y-2">
                <h2 class="font-semibold">Bewertungsraster</h2>
                <ul class="list-disc space-y-1 pl-5">
                    <li v-for="(criterion, index) in exercise.criteria" :key="index">{{ criterion }}</li>
                </ul>
            </section>
            <section v-if="exercise.solution" class="space-y-2">
                <h2 class="font-semibold">Musterlösung</h2>
                <p class="whitespace-pre-line">{{ exercise.solution }}</p>
            </section>
            <section v-if="exercise.reference || exercise.reference_url" class="space-y-2">
                <h2 class="font-semibold">Verordnungsbezug</h2>
                <a v-if="exercise.reference_url" :href="exercise.reference_url" class="underline underline-offset-4">
                    {{ exercise.reference ?? exercise.reference_url }}
                </a>
                <p v-else>{{ exercise.reference }}</p>
            </section>
        </article>
        <form class="space-y-2" @submit.prevent="togglePublication">
            <button type="submit" class="rounded-md px-4 py-2 disabled:opacity-50"
                    :class="published ? 'border bg-background' : 'bg-primary text-primary-foreground'"
                    :disabled="publication.processing">
                {{ published ? 'Aus dem Lernpfad ausblenden' : 'Im Lernpfad veröffentlichen' }}
            </button>
            <p v-if="publication.errors.revision" role="alert" class="text-sm text-destructive">
                {{ publication.errors.revision }}
            </p>
            <p v-else-if="publication.recentlySuccessful" role="status" class="text-sm">
                {{ published ? 'Die Einheit ist jetzt im Lernpfad sichtbar.' : 'Die Einheit ist jetzt ausgeblendet.' }}
            </p>
        </form>
    </main>
</template>
