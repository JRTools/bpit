<script setup lang="ts">
import RichTextContent from '@/components/RichTextContent.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import LearningBlocks from '@/components/LearningBlocks.vue';
import type { LearningExercise } from '@/components/ExerciseDraft.vue';

const props = defineProps<{
    id: string;
    area: string;
    published: boolean;
    revision: string;
    examAreas: { section: number; title: string }[];
    exercise: LearningExercise;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Inhalte prüfen', href: '/admin/learning-content' }] },
});

const publication = useForm({
    published: props.published,
    revision: props.revision,
    exam_section: props.exercise.exam_section,
});

function setPublication(published: boolean) {
    publication.published = published;
    publication.revision = props.revision;
    publication.transform(({ exam_section, ...data }) =>
        exam_section === null ? data : { ...data, exam_section });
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
            <Link :href="'/admin/learning-content/' + id + '/edit'" class="text-sm underline">Inhalt bearbeiten</Link>
        </header>

        <article class="space-y-6 rounded-xl border bg-card p-5 sm:p-8">
            <LearningBlocks v-if="exercise.blocks?.length" :blocks="exercise.blocks" :exercise="exercise" :answer="''" />
            <section v-if="exercise.goal" class="space-y-2">
                <h2 class="font-semibold">Lernziel</h2>
                <RichTextContent :html="exercise.formatted?.goal" :text="exercise.goal" />
            </section>
            <section v-if="exercise.case" class="space-y-2">
                <h2 class="font-semibold">Fallbeschreibung</h2>
                <RichTextContent class="whitespace-pre-line" :html="exercise.formatted?.case" :text="exercise.case" />
            </section>
            <section v-if="(exercise.formatted?.explanation || exercise.explanation?.length)" class="space-y-2">
                <h2 class="font-semibold">Erklärung</h2>
                <RichTextContent :html="exercise.formatted?.explanation" :text="exercise.explanation?.join('\n\n')" />
            </section>
            <section v-if="exercise.example" class="space-y-2">
                <h2 class="font-semibold">Beispiel</h2>
                <RichTextContent class="whitespace-pre-line" :html="exercise.formatted?.example" :text="exercise.example" />
            </section>
            <section class="space-y-2">
                <h2 class="font-semibold">Aufgabe</h2>
                <RichTextContent :html="exercise.prompt_html" :text="exercise.prompt" />
            </section>
            <section v-if="exercise.hint" class="space-y-2">
                <h2 class="font-semibold">Hinweis</h2>
                <RichTextContent class="whitespace-pre-line" :html="exercise.formatted?.hint" :text="exercise.hint" />
            </section>
            <section v-if="exercise.criteria?.length" class="space-y-2">
                <h2 class="font-semibold">Bewertungsraster</h2>
                <ul class="list-disc space-y-1 pl-5">
                    <li v-for="(criterion, index) in exercise.criteria" :key="index"><RichTextContent :html="exercise.formatted?.criteria?.[index]" :text="criterion" /></li>
                </ul>
            </section>
            <section v-if="exercise.solution" class="space-y-2">
                <h2 class="font-semibold">Musterlösung</h2>
                <RichTextContent class="whitespace-pre-line" :html="exercise.formatted?.solution" :text="exercise.solution" />
            </section>
            <section v-if="exercise.reference || exercise.reference_url" class="space-y-2">
                <h2 class="font-semibold">Verordnungsbezug</h2>
                <a v-if="exercise.reference_url" :href="exercise.reference_url" class="underline underline-offset-4">
                    {{ exercise.reference ?? exercise.reference_url }}
                </a>
                <p v-else>{{ exercise.reference }}</p>
            </section>
        </article>
        <form class="space-y-2" @submit.prevent="setPublication(!published)">
            <label for="exam-section" class="block font-medium">Prüfungsbereich</label>
            <select id="exam-section" v-model="publication.exam_section" class="block w-full rounded-md border bg-background p-2">
                <option :value="null" disabled>Prüfungsbereich wählen</option>
                <option v-for="area in examAreas" :key="area.section" :value="area.section">
                    § {{ area.section }} · {{ area.title }}
                </option>
            </select>
            <p v-if="publication.errors.exam_section" role="alert" class="text-sm text-destructive">
                {{ publication.errors.exam_section }}
            </p>
            <button v-if="publication.exam_section !== exercise.exam_section" type="button"
                    class="mr-2 rounded-md border bg-background px-4 py-2 disabled:opacity-50"
                    :disabled="publication.processing" @click="setPublication(published)">
                Zuordnung speichern
            </button>
            <button type="submit" class="rounded-md px-4 py-2 disabled:opacity-50"
                    :class="published ? 'border bg-background' : 'bg-primary text-primary-foreground'"
                    :disabled="publication.processing">
                {{ published ? 'Aus dem Lernpfad ausblenden' : 'Im Lernpfad veröffentlichen' }}
            </button>
            <p v-if="publication.errors.revision" role="alert" class="text-sm text-destructive">
                {{ publication.errors.revision }}
            </p>
            <p v-else-if="publication.recentlySuccessful" role="status" class="text-sm">
                Änderung gespeichert.
            </p>
        </form>
    </main>
</template>
