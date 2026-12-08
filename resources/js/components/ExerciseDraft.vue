<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import RichTextContent from '@/components/RichTextContent.vue';
import LearningBlocks from '@/components/LearningBlocks.vue';
import TimeBudget from '@/components/TimeBudget.vue';

export type LearningBlock = {
    type: 'case' | 'explanation' | 'comparison' | 'diagram' | 'timeline' | 'task' | 'rubric';
    title: string;
    text: string | null;
    html?: string | null;
};

export type LearningExercise = {
    track: string | null;
    exam_section: number | null;
    title: string;
    prompt: string;
    prompt_html?: string;
    goal?: string;
    reference?: string;
    reference_url?: string;
    case?: string;
    explanation?: string[];
    example?: string;
    hint?: string;
    criteria?: string[];
    solution?: string;
    blocks?: LearningBlock[];
    formatted?: Partial<Record<'goal' | 'case' | 'explanation' | 'example' | 'hint' | 'solution', string | null>> & {
        criteria?: (string | null)[];
    };
};

const props = defineProps<{ id: string; exercise: LearningExercise; area: string; savedAnswer: string; answerUrl?: string; embedded?: boolean }>();
const draft = useForm({ answer: props.savedAnswer });
const guided = computed(() => props.id === 'migration-options-v1');
const steps = ['Entscheiden', 'Verstehen', 'Ausprobieren', 'Anwenden', 'Auswerten'];
const step = ref(0);
const customBlocks = computed(() => {
    const blocks = props.exercise.blocks;
    if (!blocks?.length) return [];
    return [
        ...blocks,
        ...(!blocks.some(block => block.type === 'task')
            ? [{ type: 'task' as const, title: 'Anwenden', text: null }] : []),
        ...(!blocks.some(block => block.type === 'rubric') && props.exercise.criteria?.length
            ? [{ type: 'rubric' as const, title: 'Auswerten', text: null }] : []),
    ];
});
const firstDecision = ref('');
const checkedCriteria = ref<number[]>([]);
</script>

<template>
    <article :id="'unit-' + id" class="scroll-mt-24 space-y-4" :class="{ 'rounded-xl border bg-card p-5': !embedded }">
        <p v-if="!embedded || savedAnswer.trim()" class="text-sm text-muted-foreground">
            <span v-if="!embedded">{{ area }}</span><span v-if="savedAnswer.trim()">{{ embedded ? '' : ' · ' }}Entwurf gespeichert</span>
        </p>
        <h3 v-if="!embedded" class="text-lg font-semibold">{{ exercise.title }}</h3>
        <RichTextContent v-if="exercise.goal" :html="exercise.formatted?.goal" :text="exercise.goal" />
        <template v-if="!customBlocks.length">
        <nav v-if="guided" aria-label="Lernschritte" class="flex flex-wrap gap-2">
            <button v-for="(label, index) in steps" :key="label" type="button"
                    :aria-current="step === index ? 'step' : undefined"
                    class="rounded-md border px-3 py-2 text-sm"
                    :class="step === index ? 'bg-primary text-primary-foreground' : 'bg-background'"
                    @click="step = index">
                {{ label }}
            </button>
        </nav>

        <RichTextContent v-if="exercise.case && (!guided || step <= 3)" class="rounded-md bg-muted p-4" :html="exercise.formatted?.case" :text="exercise.case" />
        <div v-if="guided && step === 0" class="space-y-2">
            <label :for="id + '-decision'" class="block font-medium">Welche Variante würdest du zuerst prüfen? Begründe deine Wahl in einem Satz.</label>
            <textarea :id="id + '-decision'" v-model="firstDecision" rows="2"
                      class="w-full rounded-md border bg-background p-3" />
        </div>

        <section v-if="(exercise.formatted?.explanation || exercise.explanation?.length) && (!guided || step === 1)" class="space-y-2">
            <h4 class="font-medium">Erklärung</h4>
            <RichTextContent :html="exercise.formatted?.explanation" :text="exercise.explanation?.join('\n\n')" />
        </section>

        <details v-if="exercise.example && (!guided || step === 1)" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Ausgearbeitetes Beispiel</summary>
            <RichTextContent class="mt-2" :html="exercise.formatted?.example" :text="exercise.example" />
        </details>

        <TimeBudget v-if="guided && step === 2" />

        <RichTextContent v-if="!guided || step === 3" :html="exercise.prompt_html" :text="exercise.prompt" />
        <p v-if="guided && step === 3 && firstDecision" class="text-sm text-muted-foreground">
            Deine erste Einschätzung: {{ firstDecision }}
        </p>
        <details v-if="exercise.hint && (!guided || step === 3)" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Hinweis zur Bearbeitung</summary>
            <RichTextContent class="mt-2" :html="exercise.formatted?.hint" :text="exercise.hint" />
        </details>

        </template>

        <LearningBlocks v-if="customBlocks.length" :blocks="customBlocks" :exercise="exercise" :answer="draft.answer">
            <template #task>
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
            </template>
            <template v-if="$slots.finish" #finish><slot name="finish" /></template>
        </LearningBlocks>
        <form v-if="!customBlocks.length && (!guided || step === 3)" class="space-y-3" @submit.prevent="draft.put(answerUrl ?? '/learning/answers/' + id, { preserveScroll: true })">
            <label :for="id" class="block text-sm font-medium">Deine Antwort</label>
            <textarea :id="id" v-model="draft.answer" rows="4" maxlength="10000"
                      class="w-full rounded-md border bg-background p-3" />
            <p v-if="draft.errors.answer" role="alert">{{ draft.errors.answer }}</p>
            <button class="rounded-md border px-3 py-2 disabled:opacity-50" :disabled="draft.processing">
                Entwurf speichern
            </button>
            <span v-if="draft.recentlySuccessful" class="ml-3 text-sm" role="status">Gespeichert</span>
        </form>
        <template v-if="!customBlocks.length">

        <details v-if="!guided && exercise.criteria?.length" class="rounded-md border p-3">
            <summary class="cursor-pointer font-medium">Bewertungsraster und Beispielantwort</summary>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li v-for="(criterion, index) in exercise.criteria" :key="index"><RichTextContent :html="exercise.formatted?.criteria?.[index]" :text="criterion" /></li>
            </ul>
            <RichTextContent v-if="exercise.solution" class="mt-3" :html="exercise.formatted?.solution" :text="exercise.solution" />
        </details>
        <section v-if="guided && step === 4" class="space-y-4">
            <div v-if="draft.answer.trim()" class="space-y-1">
                <h4 class="font-semibold">Deine Antwort</h4>
                <p class="whitespace-pre-wrap rounded-md bg-muted p-3">{{ draft.answer }}</p>
            </div>
            <p v-else class="text-sm text-muted-foreground">Unter „Anwenden“ kannst du deine Lösung formulieren.</p>
            <fieldset v-if="exercise.criteria?.length" class="space-y-2">
                <legend class="mb-2 font-semibold">Welche Kriterien erfüllt deine Antwort?</legend>
                <div v-for="(criterion, index) in exercise.criteria" :key="index" class="flex items-start gap-2 rounded-md border p-3">
                    <input v-model="checkedCriteria" type="checkbox" :value="index" class="mt-1" :aria-labelledby="id + '-criterion-' + index" />
                    <RichTextContent :id="id + '-criterion-' + index" :html="exercise.formatted?.criteria?.[index]" :text="criterion" />
                </div>
                <p role="status" class="text-sm text-muted-foreground">{{ checkedCriteria.length }} von {{ exercise.criteria.length }} Kriterien markiert</p>
            </fieldset>
            <details v-if="exercise.solution" class="rounded-md border p-3">
                <summary class="cursor-pointer font-medium">Musterlösung ansehen</summary>
                <RichTextContent class="mt-2 whitespace-pre-wrap" :html="exercise.formatted?.solution" :text="exercise.solution" />
            </details>
        </section>
        <slot v-if="!guided || step === steps.length - 1" name="finish" />
        <div v-if="guided" class="flex flex-wrap items-center justify-between gap-3">
            <button v-if="step > 0" type="button" class="rounded-md border px-3 py-2" @click="step--">Voriger Abschnitt</button>
            <button v-if="step < steps.length - 1" type="button"
                    class="ml-auto rounded-md bg-primary px-3 py-2 text-primary-foreground" @click="step++">Nächster Abschnitt</button>
        </div>

        </template>
        <details v-if="exercise.reference" class="text-sm text-muted-foreground">
            <summary class="cursor-pointer">Prüfungsbezug</summary>
            <a v-if="exercise.reference_url" :href="exercise.reference_url"
               class="mt-2 inline-block underline underline-offset-4">{{ exercise.reference }}</a>
            <p v-else class="mt-2">{{ exercise.reference }}</p>
        </details>
    </article>
</template>
