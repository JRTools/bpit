<script setup lang="ts">
import RichTextContent from '@/components/RichTextContent.vue';
import { computed, nextTick, ref, watch } from 'vue';
import LearningDiagram from '@/components/LearningDiagram.vue';
import TimeBudget from '@/components/TimeBudget.vue';
import type { LearningBlock, LearningExercise } from '@/components/ExerciseDraft.vue';

const props = defineProps<{ blocks: LearningBlock[]; exercise: LearningExercise; answer: string }>();
const current = ref(0);
const checked = ref<number[]>([]);
const heading = ref<HTMLHeadingElement | null>(null);
async function goTo(index: number) {
    current.value = index;
    await nextTick();
    heading.value?.focus();
}
watch(() => props.blocks.length, length => {
    current.value = Math.max(0, Math.min(current.value, length - 1));
});
const block = computed(() => props.blocks[current.value]);
const table = computed(() => block.value?.text?.split(/\r?\n/)
    .filter(line => line.trim())
    .map(line => line.split('|').map(cell => cell.trim())) ?? []);
</script>

<template>
    <section v-if="block" class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b pb-3">
            <p class="text-sm font-medium text-muted-foreground" aria-live="polite">
                Abschnitt {{ current + 1 }} von {{ blocks.length }}
            </p>
            <details class="max-w-full text-sm">
                <summary class="cursor-pointer font-medium">Abschnittsübersicht</summary>
                <ol class="mt-2 list-decimal space-y-1 pl-6">
                    <li v-for="(entry, index) in blocks" :key="index">
                        <button type="button" class="rounded px-2 py-1 text-left hover:bg-muted"
                                :aria-current="current === index ? 'step' : undefined"
                                :class="{ 'bg-muted font-semibold': current === index }"
                                @click="($event.currentTarget as HTMLElement).closest('details')?.removeAttribute('open'); goTo(index)">{{ entry.title }}</button>
                    </li>
                </ol>
            </details>
        </div>

        <component :is="$slots.finish ? 'h2' : 'h4'" ref="heading" tabindex="-1"
                   class="scroll-mt-24 text-xl font-semibold">{{ block.title }}</component>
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
        <slot v-if="current === blocks.length - 1" name="finish" />
        <div v-if="blocks.length > 1" class="flex flex-wrap justify-between gap-3">
            <button v-if="current > 0" type="button" class="rounded-md border px-3 py-2" @click="goTo(current - 1)">Voriger Abschnitt</button>
            <button v-if="current + 1 < blocks.length" type="button" class="ml-auto rounded-md bg-primary px-3 py-2 text-primary-foreground" @click="goTo(current + 1)">Nächster Abschnitt</button>
        </div>
    </section>
</template>
