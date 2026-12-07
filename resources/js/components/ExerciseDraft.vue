<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

export type LearningExercise = {
    track: string | null;
    exam_section: number | null;
    title: string;
    prompt: string;
    goal?: string;
    reference?: string;
    reference_url?: string;
    case?: string;
    explanation?: string[];
    example?: string;
    hint?: string;
    criteria?: string[];
    solution?: string;
};

const props = defineProps<{ id: string; exercise: LearningExercise; area: string; savedAnswer: string; answerUrl?: string }>();
const draft = useForm({ answer: props.savedAnswer });
</script>

<template>
    <article :id="'unit-' + id" class="scroll-mt-24 space-y-4 rounded-xl border bg-card p-5">
        <p class="text-sm text-muted-foreground">
            {{ area }}<span v-if="savedAnswer.trim()"> · Entwurf gespeichert</span>
        </p>
        <h3 class="text-lg font-semibold">{{ exercise.title }}</h3>
        <p v-if="exercise.goal">{{ exercise.goal }}</p>
        <p v-if="exercise.case" class="rounded-md bg-muted p-4">{{ exercise.case }}</p>

        <section v-if="exercise.explanation?.length" class="space-y-2">
            <h4 class="font-medium">Erklärung</h4>
            <p v-for="paragraph in exercise.explanation" :key="paragraph">{{ paragraph }}</p>
        </section>

        <details v-if="exercise.example" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Ausgearbeitetes Beispiel</summary>
            <p class="mt-2">{{ exercise.example }}</p>
        </details>

        <p>{{ exercise.prompt }}</p>
        <details v-if="exercise.hint" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Hinweis zur Bearbeitung</summary>
            <p class="mt-2">{{ exercise.hint }}</p>
        </details>

        <form class="space-y-3" @submit.prevent="draft.put(answerUrl ?? '/learning/answers/' + id, { preserveScroll: true })">
            <label :for="id" class="block text-sm font-medium">Deine Antwort</label>
            <textarea :id="id" v-model="draft.answer" rows="4" maxlength="10000"
                      class="w-full rounded-md border bg-background p-3" />
            <p v-if="draft.errors.answer" role="alert">{{ draft.errors.answer }}</p>
            <button class="rounded-md border px-3 py-2 disabled:opacity-50" :disabled="draft.processing">
                Entwurf speichern
            </button>
            <span v-if="draft.recentlySuccessful" class="ml-3 text-sm" role="status">Gespeichert</span>
        </form>

        <details v-if="exercise.criteria?.length" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Bewertungsraster und Beispielantwort</summary>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li v-for="criterion in exercise.criteria" :key="criterion">{{ criterion }}</li>
            </ul>
            <p v-if="exercise.solution" class="mt-3">{{ exercise.solution }}</p>
        </details>
        <a v-if="exercise.reference && exercise.reference_url" :href="exercise.reference_url"
           class="inline-block text-sm text-muted-foreground underline underline-offset-4">{{ exercise.reference }}</a>
        <p v-else-if="exercise.reference" class="text-sm text-muted-foreground">{{ exercise.reference }}</p>
    </article>
</template>
