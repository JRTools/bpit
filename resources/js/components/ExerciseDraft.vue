<script setup lang="ts">
import { computed, ref } from 'vue';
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
const guided = computed(() => props.id === 'migration-options-v1');
const steps = ['Entscheiden', 'Verstehen', 'Ausprobieren', 'Anwenden', 'Auswerten'];
const step = ref(0);
const firstDecision = ref('');
const checkedCriteria = ref<number[]>([]);
const budget = ref({
    window: '' as number | '',
    acceptance: '' as number | '',
    rollback: '' as number | '',
    reserve: '' as number | '',
});
const budgetFields = [
    { key: 'window', label: 'Wartungsfenster' },
    { key: 'acceptance', label: 'Abnahme' },
    { key: 'rollback', label: 'Rollback' },
    { key: 'reserve', label: 'Reserve' },
] as const;
const availableMinutes = computed(() => {
    const { window, acceptance, rollback, reserve } = budget.value;
    if ([window, acceptance, rollback, reserve].some(value => typeof value !== 'number' || !Number.isInteger(value) || value < 0)) {
        return null;
    }
    return Number(window) - Number(acceptance) - Number(rollback) - Number(reserve);
});
const budgetSegments = computed(() => {
    if (availableMinutes.value === null || availableMinutes.value < 0 || !budget.value.window) return [];
    return [
        { label: 'Umstellung', minutes: availableMinutes.value, color: 'bg-primary' },
        { label: 'Abnahme', minutes: Number(budget.value.acceptance), color: 'bg-sky-500' },
        { label: 'Rollback', minutes: Number(budget.value.rollback), color: 'bg-orange-500' },
        { label: 'Reserve', minutes: Number(budget.value.reserve), color: 'bg-muted-foreground' },
    ];
});
</script>

<template>
    <article :id="'unit-' + id" class="scroll-mt-24 space-y-4 rounded-xl border bg-card p-5">
        <p class="text-sm text-muted-foreground">
            {{ area }}<span v-if="savedAnswer.trim()"> · Entwurf gespeichert</span>
        </p>
        <h3 class="text-lg font-semibold">{{ exercise.title }}</h3>
        <p v-if="exercise.goal">{{ exercise.goal }}</p>
        <nav v-if="guided" aria-label="Lernschritte" class="flex flex-wrap gap-2">
            <button v-for="(label, index) in steps" :key="label" type="button"
                    :aria-current="step === index ? 'step' : undefined"
                    class="rounded-md border px-3 py-2 text-sm"
                    :class="step === index ? 'bg-primary text-primary-foreground' : 'bg-background'"
                    @click="step = index">
                {{ label }}
            </button>
        </nav>

        <p v-if="exercise.case && (!guided || step <= 3)" class="rounded-md bg-muted p-4">{{ exercise.case }}</p>
        <div v-if="guided && step === 0" class="space-y-2">
            <label :for="id + '-decision'" class="block font-medium">Welche Variante würdest du zuerst prüfen? Begründe deine Wahl in einem Satz.</label>
            <textarea :id="id + '-decision'" v-model="firstDecision" rows="2"
                      class="w-full rounded-md border bg-background p-3" />
        </div>

        <section v-if="exercise.explanation?.length && (!guided || step === 1)" class="space-y-2">
            <h4 class="font-medium">Erklärung</h4>
            <p v-for="paragraph in exercise.explanation" :key="paragraph">{{ paragraph }}</p>
        </section>

        <details v-if="exercise.example && (!guided || step === 1)" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Ausgearbeitetes Beispiel</summary>
            <p class="mt-2">{{ exercise.example }}</p>
        </details>

        <section v-if="guided && step === 2" class="space-y-4 rounded-lg border p-4">
            <h4 class="font-semibold">Zeitbudget berechnen</h4>
            <p class="text-sm text-muted-foreground">Trage die Zeiten aus der Fallbeschreibung ein. Alle Angaben sind in Minuten.</p>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <label v-for="field in budgetFields" :key="field.key" class="space-y-1 text-sm">
                    <span class="block">{{ field.label }}</span>
                    <input v-model.number="budget[field.key]" type="number" min="0" step="1"
                           class="w-full rounded-md border bg-background p-2" />
                </label>
            </div>
            <p v-if="availableMinutes !== null" role="status" class="font-medium">
                {{ availableMinutes >= 0 ? availableMinutes + ' Minuten für die Umstellung' : 'Das Wartungsfenster wird um ' + Math.abs(availableMinutes) + ' Minuten überschritten.' }}
            </p>
            <div v-if="budgetSegments.length" class="space-y-2">
                <div class="flex h-3 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                    <div v-for="segment in budgetSegments" :key="segment.label" :class="segment.color"
                         :style="{ width: (segment.minutes / Number(budget.window)) * 100 + '%' }" />
                </div>
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    <li v-for="segment in budgetSegments" :key="segment.label">{{ segment.label }} · {{ segment.minutes }} Min.</li>
                </ul>
            </div>
        </section>

        <p v-if="!guided || step === 3">{{ exercise.prompt }}</p>
        <p v-if="guided && step === 3 && firstDecision" class="text-sm text-muted-foreground">
            Deine erste Einschätzung: {{ firstDecision }}
        </p>
        <details v-if="exercise.hint && (!guided || step === 3)" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Hinweis zur Bearbeitung</summary>
            <p class="mt-2">{{ exercise.hint }}</p>
        </details>

        <form v-if="!guided || step === 3" class="space-y-3" @submit.prevent="draft.put(answerUrl ?? '/learning/answers/' + id, { preserveScroll: true })">
            <label :for="id" class="block text-sm font-medium">Deine Antwort</label>
            <textarea :id="id" v-model="draft.answer" rows="4" maxlength="10000"
                      class="w-full rounded-md border bg-background p-3" />
            <p v-if="draft.errors.answer" role="alert">{{ draft.errors.answer }}</p>
            <button class="rounded-md border px-3 py-2 disabled:opacity-50" :disabled="draft.processing">
                Entwurf speichern
            </button>
            <span v-if="draft.recentlySuccessful" class="ml-3 text-sm" role="status">Gespeichert</span>
        </form>

        <details v-if="!guided && exercise.criteria?.length" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Bewertungsraster und Beispielantwort</summary>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li v-for="criterion in exercise.criteria" :key="criterion">{{ criterion }}</li>
            </ul>
            <p v-if="exercise.solution" class="mt-3">{{ exercise.solution }}</p>
        </details>
        <section v-if="guided && step === 4" class="space-y-4">
            <div v-if="draft.answer.trim()" class="space-y-1">
                <h4 class="font-semibold">Deine Antwort</h4>
                <p class="whitespace-pre-wrap rounded-md bg-muted p-3">{{ draft.answer }}</p>
            </div>
            <p v-else class="text-sm text-muted-foreground">Unter „Anwenden“ kannst du deine Lösung formulieren.</p>
            <fieldset v-if="exercise.criteria?.length" class="space-y-2">
                <legend class="mb-2 font-semibold">Welche Kriterien erfüllt deine Antwort?</legend>
                <label v-for="(criterion, index) in exercise.criteria" :key="index" class="flex items-start gap-2 rounded-md border p-3">
                    <input v-model="checkedCriteria" type="checkbox" :value="index" class="mt-1" />
                    <span>{{ criterion }}</span>
                </label>
                <p role="status" class="text-sm text-muted-foreground">{{ checkedCriteria.length }} von {{ exercise.criteria.length }} Kriterien markiert</p>
            </fieldset>
            <details v-if="exercise.solution" class="rounded-md border p-3">
                <summary class="cursor-pointer font-medium">Musterlösung ansehen</summary>
                <p class="mt-2 whitespace-pre-wrap">{{ exercise.solution }}</p>
            </details>
        </section>
        <div v-if="guided" class="flex items-center justify-between gap-3">
            <button v-if="step > 0" type="button" class="rounded-md border px-3 py-2" @click="step--">Zurück</button>
            <button v-if="step < steps.length - 1" type="button"
                    class="ml-auto rounded-md bg-primary px-3 py-2 text-primary-foreground" @click="step++">Weiter</button>
        </div>

        <a v-if="exercise.reference && exercise.reference_url" :href="exercise.reference_url"
           class="inline-block text-sm text-muted-foreground underline underline-offset-4">{{ exercise.reference }}</a>
        <p v-else-if="exercise.reference" class="text-sm text-muted-foreground">{{ exercise.reference }}</p>
    </article>
</template>
