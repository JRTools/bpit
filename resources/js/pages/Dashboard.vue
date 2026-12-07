<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import ExerciseDraft from '@/components/ExerciseDraft.vue';

const props = defineProps<{
    tracks: Record<string, string>;
    activeTrack: string | null;
    exercises: Record<string, { track: string | null; title: string; prompt: string }>;
    answers: Record<string, string>;
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Lernpfad', href: '/dashboard' }] } });

const selection = useForm({ track: props.activeTrack ?? '' });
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

        <section class="space-y-4" aria-labelledby="exercises">
            <h2 id="exercises" class="text-xl font-semibold">Verfügbare Fallaufgaben</h2>
            <p v-if="activeTrack && !Object.values(exercises).some(exercise => exercise.track === activeTrack)"
               class="text-muted-foreground">Für diese Vertiefung sind noch keine Fallaufgaben veröffentlicht.</p>
            <ExerciseDraft v-for="(exercise, id) in exercises" :key="id"
                           :id="String(id)" :title="exercise.title" :prompt="exercise.prompt"
                           :area="exercise.track ? tracks[exercise.track] : 'Gemeinsame Inhalte'"
                           :saved-answer="answers[id] ?? ''" />
        </section>
    </main>
</template>
