<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import ExerciseDraft from '@/components/ExerciseDraft.vue';
import type { LearningExercise } from '@/components/ExerciseDraft.vue';
import RichTextContent from '@/components/RichTextContent.vue';

type OutlineEntry = { key: string; title: string };
type OutlineTask = OutlineEntry & { children?: OutlineEntry[] };

const props = defineProps<{
    path: { id: number; title: string; description: string | null };
    sections: { title: string; steps: OutlineTask[] }[];
    step: { key: string; title: string; exercise_id: string | null; intro: string | null; transfer: string | null } | null;
    previous: string | null;
    next: string | null;
    exercise: LearningExercise | null;
    answer: string;
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Lernen', href: '/learn' }] } });
const showOutline = ref(false);
const containsCurrent = (entry: OutlineTask) =>
    entry.key === props.step?.key || entry.children?.some(child => child.key === props.step?.key);
const activeSection = computed(() => props.sections.find(section => section.steps.some(containsCurrent)));
const activeTask = computed(() => activeSection.value?.steps.find(containsCurrent));
const taskExpansion = ref<Record<string, boolean>>({});
const isExpanded = (entry: OutlineTask) => taskExpansion.value[entry.key] ?? Boolean(containsCurrent(entry));
watch(() => props.step?.key, () => {
    if (activeTask.value) delete taskExpansion.value[activeTask.value.key];
});
const address = (key: string) => '/learn/path/' + props.path.id + '/' + key;
</script>

<template>
    <Head :title="path.title" />
    <main class="mx-auto grid w-full max-w-7xl gap-8 px-4 py-6 sm:px-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        <div>
            <button type="button" class="rounded-md border px-3 py-2 text-sm lg:hidden"
                    aria-controls="study-outline" :aria-expanded="showOutline" @click="showOutline = !showOutline">
                Lernstruktur
            </button>
            <nav id="study-outline" aria-label="Lernstruktur" class="space-y-3 lg:block"
                 :class="showOutline ? 'mt-3' : 'hidden'">
                <Link href="/learn" class="text-sm underline">Alle Lernpfade</Link>
                <details v-for="(section, index) in sections" :key="index"
                         :open="section.steps.some(containsCurrent)" class="border-b pb-2">
                    <summary class="cursor-pointer py-2 text-sm font-medium">{{ section.title }}</summary>
                    <ol class="mt-2 space-y-1">
                        <li v-for="entry in section.steps" :key="entry.key">
                            <div class="flex items-start rounded hover:bg-muted"
                                 :class="{ 'bg-muted font-semibold': entry.key === step?.key }">
                                <button v-if="entry.children?.length" type="button"
                                        class="grid size-9 shrink-0 place-items-center rounded"
                                        :aria-label="'Unteraufgaben zu ' + entry.title"
                                        :aria-expanded="isExpanded(entry)"
                                        :aria-controls="'subtasks-' + entry.key"
                                        @click="taskExpansion[entry.key] = !isExpanded(entry)">
                                    <ChevronRight class="size-4" :class="{ 'rotate-90': isExpanded(entry) }" aria-hidden="true" />
                                </button>
                                <Link :href="address(entry.key)" @click="showOutline = false"
                                      :aria-current="entry.key === step?.key ? 'step' : undefined"
                                      class="min-w-0 flex-1 rounded p-2 text-sm"
                                      :class="{ 'pl-0': entry.children?.length }">{{ entry.title }}</Link>
                            </div>
                            <div v-if="entry.children?.length" v-show="isExpanded(entry)"
                                 :id="'subtasks-' + entry.key" class="ml-4 border-l pl-2">
                                <ol>
                                    <li v-for="child in entry.children" :key="child.key">
                                        <Link :href="address(child.key)" @click="showOutline = false"
                                              :aria-current="child.key === step?.key ? 'step' : undefined"
                                              class="block rounded p-2 text-sm hover:bg-muted"
                                              :class="{ 'bg-muted font-semibold': child.key === step?.key }">{{ child.title }}</Link>
                                    </li>
                                </ol>
                            </div>
                        </li>
                    </ol>
                </details>
            </nav>
        </div>
        <article class="w-full min-w-0 max-w-[74ch] space-y-6 justify-self-center">
            <header v-if="step" class="space-y-2">
                <p class="text-sm text-muted-foreground">{{ path.title }}</p>
                <p v-if="activeSection" class="text-sm font-medium">{{ activeSection.title }}</p>
                <Link v-if="activeTask && activeTask.key !== step.key" :href="address(activeTask.key)" class="block text-sm underline">{{ activeTask.title }}</Link>
                <h1 class="text-2xl leading-tight font-semibold sm:text-3xl">{{ step.title }}</h1>
            </header>
            <template v-if="step">
                <details v-if="exercise && step.intro" :key="step.key" class="text-sm">
                    <summary class="cursor-pointer font-medium">Einordnung im Lernpfad</summary>
                    <RichTextContent class="mt-2" :html="step.intro" />
                </details>
                <RichTextContent v-else :html="step.intro" />

                <section v-if="activeTask?.key === step.key && activeTask.children?.length" class="space-y-2 border-y py-4">
                    <h2 class="font-semibold">Unteraufgaben</h2>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li v-for="child in activeTask.children" :key="child.key">
                            <Link :href="address(child.key)" class="underline underline-offset-4">{{ child.title }}</Link>
                        </li>
                    </ol>
                </section>

                <ExerciseDraft v-if="exercise && step.exercise_id" :key="step.key" :id="step.exercise_id"
                               :exercise="exercise" area="Lerneinheit" :saved-answer="answer" embedded
                               :answer-url="address(step.key) + '/answers/' + step.exercise_id">
                    <template #finish>
                        <section v-if="step.transfer" class="space-y-2 border-t pt-4">
                            <h2 class="font-semibold">Transfer</h2>
                            <RichTextContent :html="step.transfer" />
                        </section>
                        <nav v-if="previous || next" aria-label="Lerneinheiten" class="flex flex-wrap gap-3 pt-2">
                            <Link v-if="previous" :href="address(previous)" class="rounded-md border px-4 py-2 text-sm">Vorige Lerneinheit</Link>
                            <Link v-if="next" :href="address(next)" class="ml-auto rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground">Nächste Lerneinheit</Link>
                        </nav>
                    </template>
                </ExerciseDraft>
                <template v-else>
                    <section v-if="step.transfer" class="space-y-2 border-t pt-4">
                        <h2 class="font-semibold">Transfer</h2>
                        <RichTextContent :html="step.transfer" />
                    </section>
                    <nav v-if="previous || next" aria-label="Lernpfad" class="flex flex-wrap gap-3">
                        <Link v-if="previous" :href="address(previous)" class="rounded-md border px-4 py-2 text-sm">Voriger Lernschritt</Link>
                        <Link v-if="next" :href="address(next)" class="ml-auto rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground">Nächster Lernschritt</Link>
                    </nav>
                </template>
            </template>
            <template v-else>
                <h1 class="text-3xl font-semibold">{{ path.title }}</h1>
                <p v-if="path.description">{{ path.description }}</p>
                <p>Für deine aktuelle Vertiefung sind in diesem Lernpfad keine Schritte verfügbar.</p>
            </template>
        </article>
    </main>
</template>
