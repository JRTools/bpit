<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ExerciseDraft from '@/components/ExerciseDraft.vue';
import type { LearningExercise } from '@/components/ExerciseDraft.vue';
import RichTextContent from '@/components/RichTextContent.vue';

const props = defineProps<{
    path: { id: number; title: string; description: string | null };
    sections: { title: string; steps: { key: string; title: string }[] }[];
    step: { key: string; title: string; exercise_id: string | null; intro: string | null; transfer: string | null } | null;
    previous: string | null;
    next: string | null;
    exercise: LearningExercise | null;
    answer: string;
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Lernen', href: '/learn' }] } });
const address = (key: string) => '/learn/path/' + props.path.id + '/' + key;
</script>

<template>
    <Head :title="path.title" />
    <main class="mx-auto grid w-full max-w-7xl gap-6 p-6 lg:grid-cols-[17rem_minmax(0,1fr)]">
        <nav aria-label="Lernstruktur" class="space-y-3">
            <Link href="/learn" class="text-sm underline">Alle Lernpfade</Link>
            <details v-for="(section, index) in sections" :key="index"
                     :open="section.steps.some(entry => entry.key === step?.key)" class="rounded-lg border p-3">
                <summary class="cursor-pointer font-medium">{{ section.title }}</summary>
                <ol class="mt-2 space-y-1">
                    <li v-for="entry in section.steps" :key="entry.key">
                        <Link :href="address(entry.key)" :aria-current="entry.key === step?.key ? 'step' : undefined"
                              class="block rounded p-2 text-sm hover:bg-muted"
                              :class="{ 'bg-muted font-semibold': entry.key === step?.key }">{{ entry.title }}</Link>
                    </li>
                </ol>
            </details>
        </nav>
        <article class="min-w-0 space-y-6">
            <header>
                <h1 class="text-3xl font-semibold">{{ path.title }}</h1>
                <p v-if="path.description" class="mt-2 text-muted-foreground">{{ path.description }}</p>
            </header>
            <template v-if="step">
                <h2 class="text-2xl font-semibold">{{ step.title }}</h2>
                <RichTextContent :html="step.intro" />
                <ExerciseDraft v-if="exercise && step.exercise_id" :key="step.key" :id="step.exercise_id"
                               :exercise="exercise" area="Lerneinheit" :saved-answer="answer"
                               :answer-url="address(step.key) + '/answers/' + step.exercise_id" />
                <section v-if="step.transfer" class="space-y-3 rounded-xl border bg-card p-5">
                    <h3 class="font-semibold">Transfer</h3>
                    <RichTextContent :html="step.transfer" />
                </section>
                <nav aria-label="Schrittnavigation" class="flex flex-wrap gap-3">
                    <Link v-if="previous" :href="address(previous)" class="rounded-md border px-4 py-2">Zurück</Link>
                    <Link v-if="next" :href="address(next)" class="ml-auto rounded-md bg-primary px-4 py-2 text-primary-foreground">Weiter</Link>
                </nav>
            </template>
            <p v-else>Für deine aktuelle Vertiefung sind in diesem Lernpfad keine Schritte verfügbar.</p>
        </article>
    </main>
</template>
