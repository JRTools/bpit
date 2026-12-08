<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { textToEditorHtml } from '@/lib/richText';
import DiagramEditor from '@/components/DiagramEditor.vue';
import LearningBlocks from '@/components/LearningBlocks.vue';
import type { LearningBlock, LearningExercise } from '@/components/ExerciseDraft.vue';

type Content = Omit<LearningExercise, 'track' | 'exam_section'>;
type ObjectiveHit = { id: number; objective: string; source_reference: string | null; curriculum: string };
type Placement = { id: number; learning_role: 'explain' | 'practice' | 'assess'; learning_position: number };
const props = defineProps<{
    exercise: { id: string; track: string | null; exam_section: number | null; position: number; published: boolean; content: Content } | null;
    revision: string | null;
    tracks: Record<string, string>;
    areas: Record<number, { title: string; track?: string }>;
    links: (ObjectiveHit & Placement)[];
}>();
defineOptions({ layout: { breadcrumbs: [{ title: 'Lerninhalte', href: '/admin/learning-content' }] } });

const form = useForm({
    revision: props.revision,
    track: props.exercise?.track ?? null,
    exam_section: props.exercise?.exam_section ?? null,
    position: props.exercise?.position ?? 0,
    content: { title: '', prompt: '', ...props.exercise?.content, blocks: props.exercise?.content.blocks ?? [] },
    links: props.links.map(({ id, learning_role, learning_position }) => ({ id, learning_role, learning_position })),
});
const labels = ref<Record<number, ObjectiveHit>>(Object.fromEntries(props.links.map(row => [row.id, row])));
const search = ref('');
const results = ref<ObjectiveHit[]>([]);
const searchMessage = ref('');
const preview = ref(false);
const blockKeys = new WeakMap<LearningBlock, number>();
let nextBlockKey = 0;
function blockKey(block: LearningBlock) {
    if (!blockKeys.has(block)) blockKeys.set(block, nextBlockKey++);
    return blockKeys.get(block);
}
const types: Record<LearningBlock['type'], string> = {
    case: 'Fallkarte', explanation: 'Erklärung', comparison: 'Vergleichstabelle', diagram: 'Diagramm',
    timeline: 'Zeitbudget', task: 'Antwortaufgabe', rubric: 'Bewertungsraster',
};
const roles = { explain: 'Erklären', practice: 'Üben', assess: 'Überprüfen' };
const promptHtml = ref(form.content.prompt_html ?? textToEditorHtml(form.content.prompt));
const selectedType = ref<LearningBlock['type']>('case');
const canAdd = (type: LearningBlock['type']) => form.content.blocks.length < 24
    && (!['task', 'rubric'].includes(type) || !form.content.blocks.some(block => block.type === type));
const blockOptions = computed(() => (Object.keys(types) as LearningBlock['type'][])
    .filter(canAdd)
    .map(type => ({ label: types[type], add: () => addBlock(type) })));
const areasForTrack = computed(() => Object.entries(props.areas).filter(([, area]) => !area.track || area.track === form.track));
const previewExercise = computed<LearningExercise>(() => ({ ...form.content, track: form.track, exam_section: form.exam_section }));
const legacyFields = [
    { field: 'goal', label: 'Lernziel für die Einheit' }, { field: 'case', label: 'Fallbeschreibung' },
    { field: 'example', label: 'Beispiel' }, { field: 'hint', label: 'Hinweis' },
    { field: 'reference', label: 'Quelle' }, { field: 'reference_url', label: 'Quellenlink (HTTPS)' },
] as const;

function move(index: number, offset: number) {
    const order = form.content.blocks;
    const target = index + offset;
    if (target < 0 || target >= order.length) return;
    [order[index], order[target]] = [order[target], order[index]];
}
function addBlock(type: LearningBlock['type']) {
    if (!canAdd(type)) return;
    form.content.blocks.push({ type, title: types[type], text: '' });
}
async function findObjectives() {
    searchMessage.value = '';
    try {
        const response = await fetch('/admin/learning-content/objectives/search?q=' + encodeURIComponent(search.value.trim()), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error();
        results.value = await response.json();
        if (!results.value.length) searchMessage.value = 'Keine Lernziele gefunden.';
    } catch {
        results.value = [];
        searchMessage.value = 'Die Suche ist derzeit nicht verfügbar.';
    }
}
function addObjective(hit: ObjectiveHit) {
    labels.value[hit.id] = hit;
    form.links.push({ id: hit.id, learning_role: 'practice', learning_position: 0 });
}
function replaceLines(field: 'explanation' | 'criteria', event: Event) {
    const input = event.target as HTMLTextAreaElement;
    form.content[field] = input.value.split(/\r?\n/);
}
function updatePrompt(text: string) {
    form.content.prompt = text;
    form.content.prompt_html = promptHtml.value;
}

function save() {
    form.revision = props.revision;
    form.transform(data => {
        const content = Object.fromEntries(Object.entries(data.content).filter(([, value]) => value !== '' && value !== null));
        for (const field of ['criteria', 'explanation'] as const) {
            if (data.content[field]) content[field] = data.content[field].map(line => line.trim()).filter(Boolean);
        }
        return { ...data, content };
    });
    const address = '/admin/learning-content';
    if (props.exercise) form.put(address + '/' + props.exercise.id);
    else form.post(address);
}
</script>

<template>
    <Head :title="exercise ? 'Lerneinheit bearbeiten' : 'Lerneinheit erstellen'" />
    <main class="mx-auto w-full max-w-5xl space-y-6 p-6 sm:p-10">
        <header class="space-y-2">
            <h1 class="text-3xl font-semibold">{{ exercise ? 'Lerneinheit bearbeiten' : 'Lerneinheit erstellen' }}</h1>
            <p v-if="exercise?.published" class="text-sm text-muted-foreground">Diese Einheit ist veröffentlicht. Änderungen werden beim Speichern sichtbar.</p>
            <Link v-if="exercise" :href="'/admin/learning-content/' + exercise.id" class="text-sm underline">Zur Prüfung und Freigabe</Link>
        </header>
        <form class="space-y-6" @submit.prevent="save">
            <section class="grid gap-3 rounded-xl border bg-card p-5 sm:grid-cols-2" aria-label="Stammdaten">
                <label class="block space-y-1 sm:col-span-2">Titel
                    <input v-model="form.content.title" required maxlength="255" class="block w-full rounded-md border bg-background p-2" />
                </label>
                <label class="block space-y-1">Vertiefung
                    <select v-model="form.track" class="block w-full rounded-md border bg-background p-2" @change="form.exam_section = null">
                        <option :value="null">Gemeinsame Inhalte</option>
                        <option v-for="(track, id) in tracks" :key="id" :value="id">{{ track }}</option>
                    </select>
                </label>
                <label class="block space-y-1">Prüfungsbereich
                    <select v-model="form.exam_section" required class="block w-full rounded-md border bg-background p-2">
                        <option :value="null" disabled>Prüfungsbereich wählen</option>
                        <option v-for="[id, area] in areasForTrack" :key="id" :value="Number(id)">§ {{ id }} · {{ area.title }}</option>
                    </select>
                </label>
                <div class="space-y-1 sm:col-span-2">
                    <p>Aufgabe</p>
                    <RichTextEditor v-model="promptHtml" label="Aufgabe" :options="blockOptions" @text="updatePrompt" />
                </div>
                <details class="space-y-3 sm:col-span-2">
                    <summary class="cursor-pointer">Erklärung, Hilfen und Bewertung bearbeiten</summary>
                    <label v-for="{ field, label } in legacyFields" :key="field" class="block space-y-1">{{ label }}
                        <textarea v-model="form.content[field]" rows="2" class="block w-full rounded-md border bg-background p-2" />
                    </label>
                    <label class="block space-y-1">Erklärung, ein Absatz pro Zeile
                        <textarea :value="(form.content.explanation ?? []).join('\n')" rows="3" class="block w-full rounded-md border bg-background p-2" @input="replaceLines('explanation', $event)" />
                    </label>
                    <label class="block space-y-1">Bewertungskriterien, eines pro Zeile
                        <textarea :value="(form.content.criteria ?? []).join('\n')" rows="3" class="block w-full rounded-md border bg-background p-2" @input="replaceLines('criteria', $event)" />
                    </label>
                    <label class="block space-y-1">Musterlösung
                        <textarea v-model="form.content.solution" rows="3" class="block w-full rounded-md border bg-background p-2" />
                    </label>
                </details>
            </section>

            <section class="space-y-4 rounded-xl border bg-card p-5">
                <h2 class="text-lg font-semibold">Lernschritte</h2>
                <div v-for="(block, index) in form.content.blocks" :key="blockKey(block)" class="space-y-2 rounded-md border p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-medium">{{ index + 1 }}. {{ types[block.type] }}</span>
                        <div class="flex flex-wrap gap-3 text-sm">
                            <button type="button" class="underline disabled:opacity-40" :disabled="index === 0" @click="move(index, -1)">Nach oben</button>
                            <button type="button" class="underline disabled:opacity-40" :disabled="index + 1 === form.content.blocks.length" @click="move(index, 1)">Nach unten</button>
                            <button type="button" class="underline" @click="form.content.blocks.splice(index, 1)">Entfernen</button>
                        </div>
                    </div>
                    <label class="block space-y-1 text-sm">Überschrift
                        <input v-model="block.title" required maxlength="120" class="block w-full rounded-md border bg-background p-2" />
                    </label>
                    <label v-if="block.type === 'comparison'" class="block space-y-1 text-sm">
                        Tabellenzeilen mit | zwischen den Spalten. Erste Zeile ist die Kopfzeile.
                        <textarea v-model="block.text" rows="3" maxlength="8000" class="block w-full rounded-md border bg-background p-2" />
                    </label>
                    <div v-else-if="block.type === 'diagram'" class="space-y-2 text-sm">
                        <DiagramEditor v-model="block.text" :title="block.title" />
                        <p>Textbeschreibung zum Diagramm</p>
                        <RichTextEditor :model-value="block.html ?? ''" label="Textbeschreibung zum Diagramm" @update:model-value="block.html = $event" />
                    </div>
                    <div v-else class="space-y-1 text-sm">
                        <p>Text oder Arbeitsanweisung</p>
                        <RichTextEditor
                            :model-value="block.html ?? textToEditorHtml(block.text)"
                            label="Text oder Arbeitsanweisung"
                            @update:model-value="block.html = $event"
                            @text="block.text = $event"
                        />
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <select v-model="selectedType" aria-label="Baustein auswählen" class="rounded-md border bg-background p-2">
                        <option v-for="(label, kind) in types" :key="kind" :value="kind" :disabled="!canAdd(kind)">{{ label }}</option>
                    </select>
                    <button type="button" class="rounded-md border px-3 py-2" :disabled="!canAdd(selectedType)" @click="addBlock(selectedType)">Baustein hinzufügen</button>
                    <button v-if="form.content.blocks.length" type="button" class="rounded-md border px-3 py-2" @click="preview = !preview">{{ preview ? 'Vorschau schließen' : 'Lernvorschau öffnen' }}</button>
                </div>
                <LearningBlocks v-if="preview && form.content.blocks.length" :blocks="form.content.blocks" :exercise="previewExercise" answer="" />
            </section>

            <section class="space-y-4 rounded-xl border bg-card p-5">
                <h2 class="text-lg font-semibold">Lernziele zuordnen</h2>
                <div class="flex flex-wrap gap-2">
                    <input v-model="search" aria-label="Lernziele nach Titel oder Fundstelle suchen" placeholder="Titel oder Fundstelle" class="min-w-0 grow rounded-md border bg-background p-2" @keydown.enter.prevent="findObjectives" />
                    <button type="button" :disabled="search.trim().length < 2" class="rounded-md border px-3 py-2 disabled:opacity-40" @click="findObjectives">Suchen</button>
                </div>
                <p v-if="searchMessage" role="status" class="text-sm">{{ searchMessage }}</p>
                <ul v-if="results.length" class="max-h-60 divide-y overflow-auto rounded-md border">
                    <li v-for="hit in results" :key="hit.id" class="flex items-start justify-between gap-3 p-3 text-sm">
                        <span>{{ hit.objective }}<small class="block text-muted-foreground">{{ hit.curriculum }} · {{ hit.source_reference }}</small></span>
                        <button type="button" class="underline disabled:opacity-40" :disabled="form.links.some(link => link.id === hit.id)" @click="addObjective(hit)">Zuordnen</button>
                    </li>
                </ul>
                <article v-for="(link, index) in form.links" :key="link.id" class="space-y-2 rounded-md border p-3">
                    <p class="text-sm font-medium">{{ labels[link.id]?.objective }}</p>
                    <p class="text-xs text-muted-foreground">{{ labels[link.id]?.curriculum }} · {{ labels[link.id]?.source_reference }}</p>
                    <div class="flex flex-wrap items-end gap-3 text-sm">
                        <label>Rolle
                            <select v-model="link.learning_role" class="block rounded-md border bg-background p-2">
                                <option v-for="(label, role) in roles" :key="role" :value="role">{{ label }}</option>
                            </select>
                        </label>
                        <label>Reihenfolge
                            <input v-model.number="link.learning_position" type="number" min="0" max="65535" class="block w-24 rounded-md border bg-background p-2" required />
                        </label>
                        <button type="button" class="underline" @click="form.links.splice(index, 1)">Zuordnung lösen</button>
                    </div>
                </article>
            </section>
            <p v-for="error in form.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
            <p v-if="form.recentlySuccessful" role="status" class="text-sm">Gespeichert.</p>
            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-50">
                {{ exercise?.published ? 'Änderungen speichern' : 'Entwurf speichern' }}
            </button>
        </form>
    </main>
</template>
