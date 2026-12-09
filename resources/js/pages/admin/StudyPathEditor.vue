<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import RichTextEditor from '@/components/RichTextEditor.vue';

type StepContent = { key: string; title: string; exercise_id: string | null; intro: string | null; transfer: string | null };
type Step = StepContent & { children?: StepContent[] };
type Section = { title: string; steps: Step[] };
type Path = { id: number; title: string; description: string | null; track: string | null; published: boolean; sections: Section[] };
const props = defineProps<{
    path: Path | null;
    tracks: Record<string, string>;
    exercises: { id: string; title: string; track: string | null; published: boolean }[];
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Lernstruktur verwalten', href: '/admin/study-paths' }] } });

const form = useForm({
    title: props.path?.title ?? '',
    description: props.path?.description ?? '',
    track: props.path?.track ?? null,
    published: props.path?.published ?? false,
    sections: (props.path?.sections.map(section => ({ ...section, steps: section.steps.map(step => ({ ...step, children: step.children?.map(child => ({ ...child })) ?? [] })) })) ?? []) as Section[],
});
const active = ref<string | null>(null);
const available = computed(() => props.exercises.filter(exercise => !form.track || !exercise.track || exercise.track === form.track));
const exerciseTitles = new Map(props.exercises.map(exercise => [exercise.id, exercise.title]));

function move<T>(items: T[], index: number, offset: number) {
    const target = index + offset;
    if (target < 0 || target >= items.length) return;
    [items[index], items[target]] = [items[target], items[index]];
}

function addStep(steps: StepContent[]) {
    const key = crypto.randomUUID();
    steps.push({ key, title: '', exercise_id: null, intro: null, transfer: null });
    active.value = key;
}

function selectExercise(step: StepContent) {
    if (!step.title && step.exercise_id) step.title = exerciseTitles.get(step.exercise_id) ?? '';
}

function save() {
    const base = '/admin/study-paths';
    if (props.path) form.put(base + '/' + props.path.id, { preserveScroll: true });
    else form.post(base);
}
</script>

<template>
    <Head :title="path ? 'Lernpfad bearbeiten' : 'Lernpfad anlegen'" />
    <main class="mx-auto w-full max-w-5xl space-y-6 p-6">
        <header class="space-y-2">
            <h1 class="text-3xl font-semibold">{{ path ? 'Lernpfad bearbeiten' : 'Lernpfad anlegen' }}</h1>
            <Link v-if="path?.published" :href="'/learn/path/' + path.id" class="underline">Lernpfad öffnen</Link>
        </header>
        <form class="space-y-5" @submit.prevent="save">
            <section class="grid gap-3 rounded-xl border bg-card p-5">
                <label>Titel
                    <input v-model="form.title" required maxlength="255" class="block w-full rounded-md border bg-background p-2" />
                </label>
                <label>Beschreibung
                    <textarea v-model="form.description" maxlength="2000" rows="2" class="block w-full rounded-md border bg-background p-2" />
                </label>
                <label>Vertiefung
                    <select v-model="form.track" class="block w-full rounded-md border bg-background p-2">
                        <option :value="null">Alle Vertiefungen</option>
                        <option v-for="(label, value) in tracks" :key="value" :value="value">{{ label }}</option>
                    </select>
                </label>
            </section>
            <section v-for="(section, sectionIndex) in form.sections" :key="sectionIndex" class="space-y-4 rounded-xl border bg-card p-5">
                <div class="flex flex-wrap items-end gap-3">
                    <label class="min-w-48 grow">Abschnitt
                        <input v-model="section.title" required maxlength="255" class="block w-full rounded-md border bg-background p-2" />
                    </label>
                    <button type="button" class="underline disabled:opacity-40" :disabled="sectionIndex === 0" @click="move(form.sections, sectionIndex, -1)">Nach oben</button>
                    <button type="button" class="underline disabled:opacity-40" :disabled="sectionIndex + 1 === form.sections.length" @click="move(form.sections, sectionIndex, 1)">Nach unten</button>
                    <button type="button" class="underline" @click="form.sections.splice(sectionIndex, 1)">Abschnitt entfernen</button>
                </div>
                <ol class="space-y-3">
                    <li v-for="(step, stepIndex) in section.steps" :key="step.key" class="space-y-3 rounded-lg border p-3">
                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            <button type="button" class="mr-auto font-medium underline" :aria-expanded="active === step.key" @click="active = active === step.key ? null : step.key">{{ step.title || 'Neue Aufgabe' }}</button>
                            <button type="button" class="underline disabled:opacity-40" :disabled="stepIndex === 0" @click="move(section.steps, stepIndex, -1)">Nach oben</button>
                            <button type="button" class="underline disabled:opacity-40" :disabled="stepIndex + 1 === section.steps.length" @click="move(section.steps, stepIndex, 1)">Nach unten</button>
                            <button type="button" class="underline" @click="section.steps.splice(stepIndex, 1)">Entfernen</button>
                        </div>
                        <template v-for="(entry, entryIndex) in [step, ...(step.children ?? [])]" :key="entry.key">
                            <div v-if="entryIndex > 0" class="ml-3 flex flex-wrap items-center gap-3 border-l pl-3 text-sm">
                                <button type="button" class="mr-auto font-medium underline"
                                        :aria-expanded="active === entry.key"
                                        @click="active = active === entry.key ? null : entry.key">
                                    {{ entry.title || 'Neue Unteraufgabe' }}
                                </button>
                                <template v-if="step.children">
                                    <button type="button" class="underline disabled:opacity-40" :disabled="entryIndex === 1" @click="move(step.children, entryIndex - 1, -1)">Nach oben</button>
                                    <button type="button" class="underline disabled:opacity-40" :disabled="entryIndex === step.children.length" @click="move(step.children, entryIndex - 1, 1)">Nach unten</button>
                                    <button type="button" class="underline" @click="step.children.splice(entryIndex - 1, 1)">Unteraufgabe entfernen</button>
                                </template>
                            </div>
                            <div v-if="active === entry.key" class="grid gap-3">
                                <label>Titel
                                    <input v-model="entry.title" required maxlength="255" class="block w-full rounded-md border bg-background p-2" />
                                </label>
                                <label>Vorhandene Lerneinheit
                                    <select v-model="entry.exercise_id" class="block w-full rounded-md border bg-background p-2" @change="selectExercise(entry)">
                                        <option :value="null">Eigenständiger Textschritt</option>
                                        <option v-if="entry.exercise_id && !available.some(exercise => exercise.id === entry.exercise_id)" :value="entry.exercise_id">{{ exerciseTitles.get(entry.exercise_id) ?? entry.exercise_id }} · nicht verfügbar</option>
                                        <option v-for="exercise in available" :key="exercise.id" :value="exercise.id">
                                            {{ exercise.title }}{{ exercise.published ? '' : ' · Entwurf' }}
                                        </option>
                                    </select>
                                </label>
                                <div>
                                    <p class="mb-1">Einführung oder Übergang</p>
                                    <RichTextEditor :model-value="entry.intro ?? ''" label="Einführung oder Übergang" @update:model-value="entry.intro = $event" />
                                </div>
                                <div>
                                    <p class="mb-1">Transfer und Ausblick</p>
                                    <RichTextEditor :model-value="entry.transfer ?? ''" label="Transfer und Ausblick" @update:model-value="entry.transfer = $event" />
                                </div>
                            </div>
                        </template>
                        <button type="button" class="rounded-md border px-3 py-2 text-sm disabled:opacity-40"
                                :disabled="(step.children?.length ?? 0) >= 40"
                                @click="addStep(step.children ??= [])">Unteraufgabe hinzufügen</button>
                    </li>
                </ol>
                <button type="button" class="rounded-md border px-3 py-2 disabled:opacity-40" :disabled="section.steps.length >= 40" @click="addStep(section.steps)">Aufgabe hinzufügen</button>
            </section>
            <button type="button" class="rounded-md border px-3 py-2 disabled:opacity-40" :disabled="form.sections.length >= 40" @click="form.sections.push({ title: '', steps: [] })">Abschnitt hinzufügen</button>
            <div class="space-y-3 rounded-xl border bg-card p-5">
                <label class="flex items-center gap-2"><input v-model="form.published" type="checkbox" /> Lernpfad freigeben</label>
                <p v-for="(message, field) in form.errors" :key="field" role="alert" class="text-sm text-destructive">{{ message }}</p>
                <p v-if="form.recentlySuccessful" role="status">Gespeichert.</p>
                <button type="submit" class="rounded-md bg-primary px-4 py-2 text-primary-foreground" :disabled="form.processing">Lernpfad speichern</button>
            </div>
        </form>
    </main>
</template>
