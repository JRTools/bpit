<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ExerciseDraft, { type LearningExercise } from '@/components/ExerciseDraft.vue';

defineProps<{
    curriculum: number;
    exercise: LearningExercise & { id: string };
    answer: string;
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Lehrpläne', href: '/curricula' }] } });
</script>

<template>
    <Head :title="exercise.title" />
    <main class="mx-auto w-full max-w-4xl space-y-4 p-6 sm:p-10">
        <Link :href="'/curricula/' + curriculum" class="text-sm underline underline-offset-4">Zurück zum Lehrplan</Link>
        <ExerciseDraft :id="exercise.id" :exercise="exercise" area="Lerninhalt" :saved-answer="answer"
                       :answer-url="'/curricula/' + curriculum + '/exercises/' + exercise.id" />
    </main>
</template>
