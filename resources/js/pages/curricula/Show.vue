<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';

type Exercise = { id: string; title: string; track: string | null; published: boolean };
type Objective = {
    id: number; objective: string; parent_objective_id: number | null;
    source: string | null; source_reference: string | null; competency_level: string | null;
    has_published_content: boolean; exercises: Exercise[];
    detail_count: number; linked_detail_count: number; published_detail_count: number;
};
type Item = { id: number; parent_id: number | null; title: string; reference: string | null; position: number; objective_ids: number[] };

const props = defineProps<{
    plan: { id: number; title: string; description: string | null; shared: boolean; editable: boolean; visibility_editable: boolean; items: Item[]; objectives: Objective[] };
    availableExercises?: Exercise[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Lehrpläne', href: '/curricula' }] },
});

const base = computed(() => '/curricula/' + props.plan.id);
const objectives = computed(() => new Map(props.plan.objectives.map(goal => [goal.id, goal])));
const orderedObjectives = computed(() => {
    const details = new Map<number, Objective[]>();
    for (const goal of props.plan.objectives) {
        if (goal.parent_objective_id !== null) {
            const siblings = details.get(goal.parent_objective_id) ?? [];
            siblings.push(goal);
            details.set(goal.parent_objective_id, siblings);
        }
    }
    return props.plan.objectives.filter(goal => goal.parent_objective_id === null)
        .flatMap(goal => [goal, ...(details.get(goal.id) ?? [])]);
});
const tree = computed(() => {
    const byParent = new Map<number | null, Item[]>();
    for (const item of props.plan.items) {
        const siblings = byParent.get(item.parent_id) ?? [];
        siblings.push(item);
        byParent.set(item.parent_id, siblings);
    }
    const ordered: { item: Item; depth: number }[] = [];
    const remaining = (byParent.get(null) ?? []).map(item => ({ item, depth: 0 })).reverse();
    while (remaining.length) {
        const row = remaining.pop();
        if (!row) break;
        ordered.push(row);
        const children = byParent.get(row.item.id) ?? [];
        for (const child of [...children].reverse()) remaining.push({ item: child, depth: row.depth + 1 });
    }
    return ordered;
});

const itemGaps = computed(() => props.plan.items.filter(item => item.objective_ids.length === 0).length);
const unplaced = computed(() => {
    const linked = new Set(props.plan.items.flatMap(item => item.objective_ids));
    return props.plan.objectives.filter(goal => !linked.has(goal.id) && (goal.parent_objective_id === null || !linked.has(goal.parent_objective_id))).length;
});
const exerciseGaps = computed(() => props.plan.objectives.filter(goal => goal.detail_count === 0 && !goal.has_published_content).length);

const planForm = useForm({ id: props.plan.id, title: props.plan.title, description: props.plan.description ?? '', shared: props.plan.shared });
const itemForm = useForm<{ id?: number; title: string; reference: string; position: number; parent_id?: number | null }>({
    id: undefined, title: '', reference: '', position: 0, parent_id: null,
});
const objectiveForm = useForm<{ id?: number; objective: string; item_id: number | null; parent_objective_id: number | null;
    source: string | null; source_reference: string | null; competency_level: string | null }>({
    id: undefined, objective: '', item_id: null, parent_objective_id: null,
    source: null, source_reference: null, competency_level: null,
});
const linkForm = useForm<{
    target: 'item' | 'exercise'; objective_id: number | null; item_id?: number; exercise_id?: string; linked: boolean;
}>({ target: 'exercise', objective_id: null, item_id: undefined, exercise_id: undefined, linked: true });
const itemEditor = ref<HTMLDetailsElement>();
const objectiveEditor = ref<HTMLDetailsElement>();
const linkEditor = ref<HTMLDetailsElement>();
const loadingExercises = ref(false);

function saveItem() {
    itemForm.transform(({ id, parent_id, ...fields }) => id === undefined ? { ...fields, parent_id } : { ...fields, id });
    itemForm.post(base.value + '/items', { preserveScroll: true, onSuccess: () => itemForm.reset() });
}

function saveObjective() {
    objectiveForm.transform(({ id, ...fields }) => id === undefined ? fields : { ...fields, id });
    objectiveForm.post(base.value + '/objectives', { preserveScroll: true, onSuccess: () => objectiveForm.reset() });
}

function editItem(item?: Item) {
    itemForm.reset();
    itemForm.clearErrors();
    itemForm.id = item?.id;
    itemForm.title = item?.title ?? '';
    itemForm.reference = item?.reference ?? '';
    itemForm.position = item?.position ?? 0;
    itemForm.parent_id = item ? undefined : null;
    if (itemEditor.value) itemEditor.value.open = true;
    itemEditor.value?.scrollIntoView({ block: 'center' });
}

function editObjective(goal?: Objective, itemId?: number, parentId?: number) {
    objectiveForm.reset();
    objectiveForm.clearErrors();
    objectiveForm.id = goal?.id;
    objectiveForm.objective = goal?.objective ?? '';
    objectiveForm.item_id = itemId ?? null;
    objectiveForm.parent_objective_id = goal?.parent_objective_id ?? parentId ?? null;
    objectiveForm.source = goal?.source ?? null;
    objectiveForm.source_reference = goal?.source_reference ?? null;
    objectiveForm.competency_level = goal?.competency_level ?? null;
    if (objectiveEditor.value) objectiveEditor.value.open = true;
    objectiveEditor.value?.scrollIntoView({ block: 'center' });
}

function openLink(target: 'item' | 'exercise', id: number, exerciseId?: string) {
    linkForm.reset();
    linkForm.clearErrors();
    linkForm.target = target;
    linkForm.objective_id = target === 'exercise' ? id : null;
    linkForm.item_id = target === 'item' ? id : undefined;
    linkForm.exercise_id = exerciseId;
    linkForm.linked = !exerciseId;
    if (target === 'exercise' && !props.availableExercises && !loadingExercises.value) {
        loadingExercises.value = true;
        router.reload({ only: ['availableExercises'], onFinish: () => { loadingExercises.value = false; } });
    }
    void nextTick(() => {
        if (linkEditor.value) linkEditor.value.open = true;
        linkEditor.value?.scrollIntoView({ block: 'center' });
    });
}

function saveLink() {
    linkForm.transform(({ item_id, exercise_id, ...fields }) =>
        fields.target === 'item' ? { ...fields, item_id } : { ...fields, exercise_id });
    linkForm.patch(base.value + '/links', { preserveScroll: true });
}

function unlinkItem(item: number, objective: number) {
    linkForm.reset();
    linkForm.clearErrors();
    linkForm.target = 'item';
    linkForm.item_id = item;
    linkForm.objective_id = objective;
    linkForm.exercise_id = undefined;
    linkForm.linked = false;
    void nextTick(() => {
        if (linkEditor.value) linkEditor.value.open = true;
        linkEditor.value?.scrollIntoView({ block: 'center' });
    });
}
</script>

<template>
    <Head :title="plan.title" />
    <main class="mx-auto w-full max-w-6xl space-y-8 p-6 sm:p-10">
        <header class="space-y-2">
            <Link href="/curricula" class="text-sm underline underline-offset-4">Alle Lehrpläne</Link>
            <h1 class="text-3xl font-semibold">{{ plan.title }}</h1>
            <p v-if="plan.description" class="whitespace-pre-line text-muted-foreground">{{ plan.description }}</p>
        </header>

        <ul class="flex flex-wrap gap-3 text-sm" aria-label="Abdeckung">
            <li class="rounded-md border px-3 py-2">{{ itemGaps }} Punkte ohne Lernziel</li>
            <li class="rounded-md border px-3 py-2">{{ unplaced }} Lernziele ohne Gliederungspunkt</li>
            <li class="rounded-md border px-3 py-2">{{ exerciseGaps }} Lernziele ohne veröffentlichten Inhalt</li>
        </ul>
        <details v-if="plan.editable" class="rounded-xl border bg-card p-4">
            <summary class="cursor-pointer font-medium">Lehrplan bearbeiten</summary>
            <form class="mt-4 space-y-2" @submit.prevent="planForm.post('/curricula', { preserveScroll: true })">
                <label for="edit-plan-title" class="block text-sm">Titel</label>
                <input id="edit-plan-title" v-model="planForm.title" required maxlength="255" class="w-full rounded-md border bg-background p-2" />
                <label for="edit-plan-description" class="block text-sm">Beschreibung</label>
                <textarea id="edit-plan-description" v-model="planForm.description" maxlength="3000" rows="2" class="w-full rounded-md border bg-background p-2" />
                <label v-if="plan.visibility_editable" class="flex items-center gap-2 text-sm">
                    <input v-model="planForm.shared" type="checkbox" /> Für angemeldete Lernende sichtbar
                </label>
                <p v-for="error in planForm.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
                <button :disabled="planForm.processing" class="rounded-md border px-3 py-2">Speichern</button>
            </form>
        </details>

        <section aria-labelledby="structure" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="structure" class="text-xl font-semibold">Gliederung</h2>
                <button v-if="plan.editable" type="button" class="rounded-md border px-3 py-2 text-sm" @click="editItem()">
                    Gliederungspunkt anlegen
                </button>
            </div>
            <p v-if="!tree.length" class="text-sm text-muted-foreground">Der Lehrplan hat noch keine Gliederungspunkte.</p>
            <article v-for="{ item, depth } in tree" :key="item.id" class="space-y-2 rounded-lg border bg-card p-4"
                     :style="{ marginInlineStart: Math.min(depth, 4) * 0.75 + 'rem' }">
                <h3 class="font-semibold">{{ item.title }}</h3>
                <p v-if="item.reference" class="text-sm text-muted-foreground">{{ item.reference }}</p>
                <p v-if="!item.objective_ids.length" class="text-sm text-muted-foreground">Noch kein Lernziel zugeordnet.</p>
                <ul v-else class="list-disc space-y-1 pl-4 text-sm">
                    <li v-for="id in item.objective_ids" :key="id">
                        <a :href="'#goal-' + id" class="underline underline-offset-4">{{ objectives.get(id)?.objective }}</a>
                        <span v-if="objectives.get(id)?.detail_count === 0 && !objectives.get(id)?.has_published_content" class="ml-2 text-muted-foreground">Ohne veröffentlichten Inhalt</span>
                        <button v-if="plan.editable" type="button" class="ml-2 underline" @click="unlinkItem(item.id, id)">Zuordnung lösen</button>
                    </li>
                </ul>
                <div v-if="plan.editable" class="flex flex-wrap gap-3 text-sm">
                    <button type="button" class="underline" @click="editItem(item)">Punkt bearbeiten</button>
                    <button type="button" class="underline" @click="editObjective(undefined, item.id)">Lernziel anlegen</button>
                    <button type="button" class="underline" @click="openLink('item', item.id)">Vorhandenes Lernziel zuordnen</button>
                </div>
            </article>
            <details v-if="plan.editable" ref="itemEditor" class="rounded-xl border bg-card p-4">
                <summary class="cursor-pointer font-medium">{{ itemForm.id ? 'Gliederungspunkt bearbeiten' : 'Gliederungspunkt anlegen' }}</summary>
                <form class="mt-4 space-y-2" @submit.prevent="saveItem">
                    <label for="item-title" class="block text-sm">Titel</label>
                    <input id="item-title" v-model="itemForm.title" required maxlength="255" class="w-full rounded-md border bg-background p-2" />
                    <label for="item-reference" class="block text-sm">Verordnungsbezug</label>
                    <input id="item-reference" v-model="itemForm.reference" maxlength="255" class="w-full rounded-md border bg-background p-2" />
                    <template v-if="!itemForm.id">
                        <label for="parent-item" class="block text-sm">Übergeordneter Punkt</label>
                        <select id="parent-item" v-model="itemForm.parent_id" class="w-full rounded-md border bg-background p-2">
                            <option :value="null">Oberste Ebene</option>
                            <option v-for="{ item, depth } in tree" :key="item.id" :value="item.id">{{ '· '.repeat(depth) + item.title }}</option>
                        </select>
                    </template>
                    <label for="item-position" class="block text-sm">Position auf dieser Ebene</label>
                    <input id="item-position" v-model.number="itemForm.position" type="number" min="0" max="65535" required class="rounded-md border bg-background p-2" />
                    <p v-for="error in itemForm.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
                    <button :disabled="itemForm.processing" class="block rounded-md bg-primary px-3 py-2 text-primary-foreground">Punkt speichern</button>
                </form>
            </details>
        </section>

        <section aria-labelledby="objectives" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="objectives" class="text-xl font-semibold">Lernziele und Inhalte</h2>
                <button v-if="plan.editable" type="button" class="rounded-md border px-3 py-2 text-sm" @click="editObjective()">
                    Lernziel anlegen
                </button>
            </div>
            <p v-if="!plan.objectives.length" class="text-sm text-muted-foreground">Es sind noch keine Lernziele vorhanden.</p>
            <article v-for="goal in orderedObjectives" :id="'goal-' + goal.id" :key="goal.id"
                     class="scroll-mt-24 space-y-2 rounded-lg border bg-card p-4" :class="{ 'ml-5': goal.parent_objective_id !== null }">
                <h3 class="whitespace-pre-line font-semibold">{{ goal.objective }}</h3>
                <p v-if="goal.parent_objective_id !== null" class="text-sm text-muted-foreground">
                    Detailziel zu <a :href="'#goal-' + goal.parent_objective_id" class="underline">{{ objectives.get(goal.parent_objective_id)?.objective }}</a>
                </p>
                <p v-if="goal.source || goal.competency_level" class="text-sm text-muted-foreground">
                    {{ [goal.source, goal.source_reference, goal.competency_level].filter(Boolean).join(' · ') }}
                </p>
                <p v-if="goal.detail_count" class="text-sm font-medium">
                    {{ goal.published_detail_count }} von {{ goal.detail_count }} Detailzielen mit veröffentlichtem Inhalt
                    · {{ goal.linked_detail_count }} mit zugeordnetem Inhalt
                </p>
                <p v-if="!goal.exercises.length && goal.detail_count === 0" class="text-sm text-muted-foreground">Kein sichtbarer Lerninhalt zugeordnet.</p>
                <ul v-if="goal.exercises.length" class="list-disc space-y-1 pl-4 text-sm">
                    <li v-for="exercise in goal.exercises" :key="exercise.id">
                        <Link v-if="exercise.published" :href="base + '/exercises/' + exercise.id" class="underline underline-offset-4">
                            {{ exercise.title }}
                        </Link>
                        <span v-else>{{ exercise.title }} · Entwurf</span>
                        <button v-if="plan.editable" type="button" class="ml-2 underline" @click="openLink('exercise', goal.id, exercise.id)">Zuordnung lösen</button>
                    </li>
                </ul>
                <div v-if="plan.editable" class="flex flex-wrap gap-3 text-sm">
                    <button v-if="goal.parent_objective_id === null" type="button" class="underline" @click="editObjective(undefined, undefined, goal.id)">Detailziel anlegen</button>
                    <button type="button" class="underline" @click="editObjective(goal)">Lernziel bearbeiten</button>
                    <button type="button" class="underline" @click="openLink('exercise', goal.id)">Lerninhalt zuordnen</button>
                </div>
            </article>
            <details v-if="plan.editable" ref="objectiveEditor" class="rounded-xl border bg-card p-4">
                <summary class="cursor-pointer font-medium">{{ objectiveForm.id ? 'Lernziel bearbeiten' : 'Lernziel anlegen' }}</summary>
                <form class="mt-4 space-y-2" @submit.prevent="saveObjective">
                    <label for="objective-text" class="block text-sm">Überprüfbares Lernziel</label>
                    <textarea id="objective-text" v-model="objectiveForm.objective" rows="3" required maxlength="4000" class="w-full rounded-md border bg-background p-2" />
                    <label for="parent-objective" class="block text-sm">Übergeordnetes Lernziel</label>
                    <select id="parent-objective" v-model="objectiveForm.parent_objective_id" class="w-full rounded-md border bg-background p-2">
                        <option :value="null">Eigenständiges Lernziel</option>
                        <option v-for="goal in plan.objectives.filter(goal => goal.parent_objective_id === null && goal.id !== objectiveForm.id)" :key="goal.id" :value="goal.id">{{ goal.objective }}</option>
                    </select>
                    <label for="objective-source" class="block text-sm">Quelle</label>
                    <input id="objective-source" v-model="objectiveForm.source" maxlength="100" class="w-full rounded-md border bg-background p-2" />
                    <label for="objective-source-reference" class="block text-sm">Fundstelle</label>
                    <input id="objective-source-reference" v-model="objectiveForm.source_reference" maxlength="160" class="w-full rounded-md border bg-background p-2" />
                    <label for="objective-level" class="block text-sm">Kompetenzniveau</label>
                    <input id="objective-level" v-model="objectiveForm.competency_level" maxlength="160" class="w-full rounded-md border bg-background p-2" />
                    <label for="objective-item" class="block text-sm">Gliederungspunkt zuordnen</label>
                    <select id="objective-item" v-model="objectiveForm.item_id" class="w-full rounded-md border bg-background p-2">
                        <option :value="null">Keinen Punkt zusätzlich zuordnen</option>
                        <option v-for="{ item, depth } in tree" :key="item.id" :value="item.id">{{ '· '.repeat(depth) + item.title }}</option>
                    </select>
                    <p v-for="error in objectiveForm.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
                    <button :disabled="objectiveForm.processing" class="rounded-md bg-primary px-3 py-2 text-primary-foreground">Lernziel speichern</button>
                </form>
            </details>
            <details v-if="plan.editable && (linkForm.item_id || linkForm.objective_id)" ref="linkEditor" open class="rounded-xl border bg-card p-4">
                <summary class="cursor-pointer font-medium">{{ linkForm.linked ? 'Zuordnung anlegen' : 'Zuordnung lösen' }}</summary>
                <form class="mt-4 space-y-2" @submit.prevent="saveLink">
                    <template v-if="linkForm.linked && linkForm.target === 'item'">
                        <label for="linked-goal" class="block text-sm">Lernziel</label>
                        <select id="linked-goal" v-model="linkForm.objective_id" required class="w-full rounded-md border bg-background p-2">
                            <option :value="null">Lernziel wählen</option>
                            <option v-for="goal in plan.objectives" :key="goal.id" :value="goal.id">{{ goal.objective }}</option>
                        </select>
                    </template>
                    <template v-else-if="linkForm.linked">
                        <label for="linked-exercise" class="block text-sm">Lerneinheit</label>
                        <select id="linked-exercise" v-model="linkForm.exercise_id" required
                                class="w-full rounded-md border bg-background p-2" :disabled="loadingExercises">
                            <option :value="undefined">{{ loadingExercises ? 'Inhalte werden geladen …' : 'Lerneinheit wählen' }}</option>
                            <option v-for="exercise in availableExercises" :key="exercise.id" :value="exercise.id">
                                {{ exercise.title }}{{ exercise.published ? '' : ' · Entwurf' }}
                            </option>
                        </select>
                    </template>
                    <p v-else class="text-sm">Die Zuordnung wird gelöst. Das Lernziel und der Lerninhalt bleiben verfügbar.</p>
                    <p v-for="error in linkForm.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
                    <p v-if="linkForm.recentlySuccessful" role="status" class="text-sm">Zuordnung gespeichert.</p>
                    <button :disabled="linkForm.processing || (linkForm.target === 'exercise' && !linkForm.exercise_id) || !linkForm.objective_id"
                            class="rounded-md border px-3 py-2 disabled:opacity-50">
                        {{ linkForm.linked ? 'Zuordnen' : 'Zuordnung lösen' }}
                    </button>
                </form>
            </details>
        </section>
    </main>
</template>
