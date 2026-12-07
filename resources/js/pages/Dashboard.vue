<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import ExerciseDraft, { type LearningExercise } from '@/components/ExerciseDraft.vue';

const props = defineProps<{
    tracks: Record<string, string>;
    activeTrack: string | null;
    examParts: { id: string; title: string; section: number; areas: { section: number; title: string }[] }[];
    exercises: Record<string, LearningExercise>;
    answers: Record<string, string>;
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Lernpfad', href: '/dashboard' }] } });

const selection = useForm({ track: props.activeTrack ?? '' });
const groupedExercises = computed(() => {
    const groups: Record<number, [string, LearningExercise][]> = {};
    for (const [id, exercise] of Object.entries(props.exercises)) {
        if (exercise.exam_section !== null) {
            (groups[exercise.exam_section] ??= []).push([id, exercise]);
        }
    }
    return groups;
});
const nextExercise = computed(() => props.examParts
    .flatMap(part => part.areas.flatMap(area => groupedExercises.value[area.section] ?? []))
    .find(([id]) => !props.answers[id]?.trim()));
</script>

<template>
    <Head title="Lernpfad" />
    <main class="mx-auto w-full max-w-4xl space-y-8 px-6 py-10 sm:px-10">
        <header class="space-y-2">
            <h1 class="text-4xl font-semibold tracking-tight">Dein Lernpfad</h1>
            <p class="text-muted-foreground">Bereite dich mit Fallaufgaben auf den Bachelor Professional in IT vor.</p>
        </header>

        <form class="space-y-3 rounded-xl border bg-card p-5"
              @submit.prevent="selection.patch('/learning/track', { preserveScroll: true })">
            <label for="track" class="block font-medium">Aktive Vertiefung</label>
            <div class="flex flex-wrap gap-3">
                <select id="track" v-model="selection.track" class="min-w-0 grow rounded-md border bg-background px-3 py-2">
                    <option value="">Gemeinsame Inhalte</option>
                    <option v-for="(label, id) in tracks" :key="id" :value="id">{{ label }}</option>
                </select>
                <button class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-50"
                        :disabled="selection.processing || selection.track === (activeTrack ?? '')">
                    Auswahl speichern
                </button>
            </div>
            <p v-if="selection.errors.track" role="alert">{{ selection.errors.track }}</p>
        </form>

        <nav aria-label="Prüfungsteile" class="flex flex-wrap gap-2">
            <a v-for="part in examParts" :key="part.id" :href="'#' + part.id"
               class="rounded-md border px-3 py-2 text-sm hover:bg-muted">
                {{ part.title }}
            </a>
        </nav>

        <a v-if="nextExercise" :href="'#unit-' + nextExercise[0]"
           class="inline-block rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground">
            Empfohlene Einheit öffnen
        </a>

        <section v-for="part in examParts" :id="part.id" :key="part.id" class="scroll-mt-24 space-y-3"
                 :aria-labelledby="'heading-' + part.id">
            <h2 :id="'heading-' + part.id" class="text-xl font-semibold">{{ part.title }}</h2>
            <p v-if="part.areas.length === 0" class="text-sm text-muted-foreground">
                Wähle eine Vertiefung, um den zugehörigen Prüfungsbereich zu sehen.
            </p>
            <details v-for="area in part.areas" :key="area.section"
                     :open="Boolean(groupedExercises[area.section]?.length)"
                     class="rounded-xl border bg-card p-4">
                <summary class="cursor-pointer font-medium">{{ area.title }}</summary>
                <div class="mt-4 space-y-4">
                    <p v-if="!groupedExercises[area.section]?.length" class="text-sm text-muted-foreground">
                        Für diesen Prüfungsbereich sind noch keine Lerneinheiten veröffentlicht.
                    </p>
                    <ExerciseDraft v-for="[id, exercise] in groupedExercises[area.section]" :key="id"
                                   :id="id" :exercise="exercise"
                                   :area="exercise.track ? tracks[exercise.track] : 'Gemeinsame Inhalte'"
                                   :saved-answer="answers[id] ?? ''" />
                </div>
            </details>
        </section>
    </main>
</template>
