<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import ExerciseDraft, { type LearningExercise } from '@/components/ExerciseDraft.vue';
import LearningTree, { type LearningNode } from '@/components/LearningTree.vue';

type Item = { id: number; parent_id: number | null; title: string; reference: string | null; objective_ids: number[] };
type Goal = { id: number; parent_objective_id: number | null; objective: string; source_reference: string | null };
type PathExercise = { id: string; title: string; learning_role: 'explain' | 'practice' | 'assess' };
const props = defineProps<{
    activeSection: number | null;
    plans: { id: number; title: string }[];
    plan: { id: number; title: string; items: Item[] } | null;
    goals: Goal[];
    goal: (Goal & { exercises: PathExercise[] }) | null;
    exercise: (LearningExercise & { id: string }) | null;
    answer: string;
}>();
defineOptions({ layout: { breadcrumbs: [{ title: 'Lernen', href: '/learn' }] } });

const roles = { explain: 'Verstehen', practice: 'Üben', assess: 'Anwenden und überprüfen' };
const goalById = computed(() => new Map(props.goals.map(goal => [goal.id, goal])));
const tree = computed(() => {
    const children = new Map<number | null, Item[]>();
    const details = new Map<number | null, Goal[]>();
    const directlyPlaced = new Set(props.plan?.items.flatMap(item => item.objective_ids));
    for (const item of props.plan?.items ?? []) {
        const siblings = children.get(item.parent_id) ?? [];
        siblings.push(item);
        children.set(item.parent_id, siblings);
    }
    for (const goal of props.goals) {
        const siblings = details.get(goal.parent_objective_id) ?? [];
        siblings.push(goal);
        details.set(goal.parent_objective_id, siblings);
    }
    function goalNode(goal: Goal, withChildren = true): LearningNode {
        const nodes = withChildren ? (details.get(goal.id) ?? []).map(detail => goalNode(detail, false)) : [];
        return {
            key: 'goal-' + goal.id, goal: goal.id, label: goal.objective.replace(/^\[[^\]]+\] /, ''),
            children: nodes, expanded: goal.id === props.goal?.id || nodes.some(node => node.expanded),
        };
    }
    function itemNodes(parent: number | null): LearningNode[] {
        return (children.get(parent) ?? []).map(item => {
            const nodes = [
                ...itemNodes(item.id),
                ...item.objective_ids.flatMap(id => {
                    const goal = goalById.value.get(id);
                    return goal ? [goalNode(goal)] : [];
                }),
            ];
            return { key: 'item-' + item.id, label: item.title, children: nodes, expanded: nodes.some(node => node.expanded)
                || (!props.goal && props.activeSection !== null && item.reference === '§ ' + props.activeSection + ' BAProITFPrV') };
        });
    }
    const structure = itemNodes(null);
    const unplaced = props.goals.filter(goal => !directlyPlaced.has(goal.id)
        && (goal.parent_objective_id === null || !directlyPlaced.has(goal.parent_objective_id)));
    if (unplaced.length) {
        const nodes = unplaced.filter(goal => goal.parent_objective_id === null || directlyPlaced.has(goal.id)
            || !unplaced.some(parent => parent.id === goal.parent_objective_id)).map(goal => goalNode(goal));
        if (nodes.length) structure.push({ key: 'unplaced', label: 'Weitere Lernziele', children: nodes, expanded: nodes.some(node => node.expanded) });
    }
    return structure;
});
const details = computed(() => props.goals.filter(goal => goal.parent_objective_id === props.goal?.id));
function address(goal: number, exercise?: string) {
    return '/learn?' + new URLSearchParams({
        plan: String(props.plan?.id), goal: String(goal), ...(exercise ? { exercise } : {}),
    });
}
function switchPlan(event: Event) {
    router.get('/learn', { plan: Number((event.target as HTMLSelectElement).value) });
}
</script>

<template>
    <Head title="Lernen" />
    <main class="grid w-full gap-6 p-5 lg:grid-cols-[minmax(16rem,20rem)_minmax(0,1fr)]">
        <aside class="space-y-4 rounded-xl border bg-card p-4 lg:sticky lg:top-16 lg:max-h-[80vh] lg:self-start lg:overflow-auto">
            <h1 class="text-xl font-semibold">Lernstruktur</h1>
            <label v-if="plans.length" class="block space-y-1 text-sm">Lehrplan
                <select :value="plan?.id" class="block w-full rounded-md border bg-background p-2" @change="switchPlan">
                    <option v-for="option in plans" :key="option.id" :value="option.id">{{ option.title }}</option>
                </select>
            </label>
            <nav v-if="plan" aria-label="Themenfelder und Lernziele">
                <LearningTree :nodes="tree" :plan="plan.id" :active="goal?.id" />
            </nav>
        </aside>

        <section class="min-w-0 space-y-5">
            <p v-if="!plan">Dir steht derzeit kein Lehrplan zur Verfügung.</p>
            <p v-else-if="!goal">Wähle ein Lernziel in der Lernstruktur, um den Lernweg zu öffnen.</p>
            <template v-else>
                <header class="space-y-2">
                    <p v-if="goal.source_reference" class="text-sm text-muted-foreground">{{ goal.source_reference }}</p>
                    <h2 class="text-2xl font-semibold">{{ goal.objective.replace(/^\[[^\]]+\] /, '') }}</h2>
                    <Link v-if="goal.exercises.length && !exercise" :href="address(goal.id, goal.exercises[0].id)"
                          class="inline-block rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground">Lernweg starten</Link>
                </header>

                <div v-if="goal.exercises.length" class="space-y-3 rounded-xl border bg-card p-4">
                    <div v-for="(label, role) in roles" :key="role">
                        <template v-if="goal.exercises.some(entry => entry.learning_role === role)">
                            <h3 class="font-medium">{{ label }}</h3>
                            <ul class="mt-1 space-y-1">
                                <li v-for="entry in goal.exercises.filter(entry => entry.learning_role === role)" :key="entry.id">
                                    <Link :href="address(goal.id, entry.id)" class="text-sm underline underline-offset-4"
                                          :aria-current="exercise?.id === entry.id ? 'page' : undefined">{{ entry.title }}</Link>
                                </li>
                            </ul>
                        </template>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground">Für dieses Lernziel sind noch keine passenden Einheiten veröffentlicht.</p>

                <ExerciseDraft v-if="exercise && plan" :key="exercise.id" :id="exercise.id" :exercise="exercise"
                               area="Lerneinheit" :saved-answer="answer" :answer-url="'/learn/answers/' + plan.id + '/' + exercise.id + '?goal=' + goal.id" />
                <details v-if="details.length" class="rounded-xl border bg-card p-4">
                    <summary class="cursor-pointer font-medium">Detailziele</summary>
                    <ul class="mt-2 space-y-2">
                        <li v-for="detail in details" :key="detail.id">
                            <Link :href="address(detail.id)" class="text-sm underline">{{ detail.objective }}</Link>
                        </li>
                    </ul>
                </details>
            </template>
        </section>
    </main>
</template>
