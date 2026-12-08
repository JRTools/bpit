<script setup lang="ts">
import RichTextContent from '@/components/RichTextContent.vue';
import { computed, ref, watch } from 'vue';
import LearningDiagram from '@/components/LearningDiagram.vue';
import TimeBudget from '@/components/TimeBudget.vue';
import type { LearningBlock, LearningExercise } from '@/components/ExerciseDraft.vue';

const props = defineProps<{ blocks: LearningBlock[]; exercise: LearningExercise; answer: string }>();
const current = ref(0);
const checked = ref<number[]>([]);
watch(() => props.blocks.length, length => {
    current.value = Math.max(0, Math.min(current.value, length - 1));
});
const block = computed(() => props.blocks[current.value]);
const table = computed(() => block.value?.text?.split(/\r?\n/)
    .filter(line => line.trim())
    .map(line => line.split('|').map(cell => cell.trim())) ?? []);
</script>

<template>
    <section v-if="block" class="space-y-4 rounded-lg border p-4">
        <nav aria-label="Lernschritte" class="flex flex-wrap gap-2">
            <button v-for="(entry, index) in blocks" :key="index" type="button"
                    :aria-current="current === index ? 'step' : undefined"
                    class="rounded-md border px-3 py-2 text-sm"
                    :class="current === index ? 'bg-primary text-primary-foreground' : 'bg-background'"
                    @click="current = index">{{ entry.title }}</button>
        </nav>

        <h4 class="text-lg font-semibold">{{ block.title }}</h4>
        <div v-if="block.type === 'comparison' && table.length" class="overflow-auto rounded-md border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted"><tr><th v-for="(cell, index) in table[0]" :key="index" scope="col" class="p-3">{{ cell }}</th></tr></thead>
                <tbody class="divide-y"><tr v-for="(row, index) in table.slice(1)" :key="index"><td v-for="(cell, column) in row" :key="column" class="p-3">{{ cell }}</td></tr></tbody>
            </table>
        </div>
        <LearningDiagram v-else-if="block.type === 'diagram'" :source="block.text" :title="block.title">
            <RichTextContent v-if="block.html" :html="block.html" />
        </LearningDiagram>
        <RichTextContent
            v-else
            :html="block.html"
            :text="block.text"
            :class="{ 'rounded-md bg-muted p-4': block.type === 'case' }"
        />

        <TimeBudget v-if="block.type === 'timeline'" :key="current" />
        <template v-if="block.type === 'task'">
            <RichTextContent :html="exercise.prompt_html" :text="exercise.prompt" />
            <details v-if="exercise.hint" class="rounded-md border p-3">
                <summary class="cursor-pointer">Hinweis anzeigen</summary>
                <RichTextContent class="mt-2 whitespace-pre-wrap" :html="exercise.formatted?.hint" :text="exercise.hint" />
            </details>
            <slot name="task" />
        </template>
        <template v-if="block.type === 'rubric'">
            <p v-if="answer.trim()" class="whitespace-pre-wrap rounded-md bg-muted p-3">{{ answer }}</p>
            <fieldset v-if="exercise.criteria?.length" class="space-y-2">
                <legend class="mb-2 font-semibold">Welche Kriterien erfüllt deine Antwort?</legend>
                <div v-for="(criterion, index) in exercise.criteria" :key="index" class="flex items-start gap-2">
                    <input v-model="checked" type="checkbox" :value="index" class="mt-1" :aria-label="criterion" />
                    <RichTextContent :html="exercise.formatted?.criteria?.[index]" :text="criterion" />
                </div>
                <p role="status" class="text-sm text-muted-foreground">{{ checked.length }} von {{ exercise.criteria.length }} Kriterien markiert</p>
            </fieldset>
            <details v-if="exercise.solution" class="rounded-md border p-3">
                <summary class="cursor-pointer">Musterlösung ansehen</summary>
                <RichTextContent class="mt-2 whitespace-pre-wrap" :html="exercise.formatted?.solution" :text="exercise.solution" />
            </details>
        </template>
        <div class="flex justify-between gap-3">
            <button v-if="current > 0" type="button" class="rounded-md border px-3 py-2" @click="current--">Zurück</button>
            <button v-if="current + 1 < blocks.length" type="button" class="ml-auto rounded-md bg-primary px-3 py-2 text-primary-foreground" @click="current++">Weiter</button>
        </div>
    </section>
</template>
