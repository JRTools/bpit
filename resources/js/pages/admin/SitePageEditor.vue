<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { textToEditorHtml } from '@/lib/richText';

type Page = { id: number; title: string; slug: string; kind: 'page' | 'collection'; visibility: number; body: string | null; body_html: string | null; menu_label: string | null; menu_position: number; published: boolean };
const props = defineProps<{ page: Page | null; visibilities: Record<number, string>; entries: { id: number; title: string; visibility: number }[]; selected: number[] }>();
defineOptions({ layout: { breadcrumbs: [{ title: 'Webseiten', href: '/admin/site-pages' }] } });

const form = useForm({
    title: props.page?.title ?? '', slug: props.page?.slug ?? '', kind: props.page?.kind ?? 'page',
    visibility: props.page?.visibility ?? 0, body: props.page?.body ?? '', body_html: props.page?.body_html ?? null,
    menu_label: props.page?.menu_label ?? '', menu_position: props.page?.menu_position ?? 0,
    published: props.page?.published ?? false, entries: [...props.selected],
});
const bodyHtml = ref(form.body_html ?? textToEditorHtml(form.body));
const bodyLabel = computed(() => form.kind === 'collection' ? 'Einleitung' : 'Seiteninhalt');
function updateBody(text: string) {
    form.body = text;
    form.body_html = text ? bodyHtml.value : null;
}
const pick = ref<number | null>(null);
const available = computed(() => props.entries.filter(entry => !form.entries.includes(entry.id)));
const labels = new Map(props.entries.map(entry => [entry.id, entry]));
const address = computed(() => form.slug === 'startseite' ? '/' : '/info/' + form.slug);
const visibleLink = computed(() => props.page?.published ? (props.page.slug === 'startseite' ? '/' : '/info/' + props.page.slug) : null);

function move(index: number, offset: number) {
    const target = index + offset;
    if (target < 0 || target >= form.entries.length) return;
    [form.entries[index], form.entries[target]] = [form.entries[target], form.entries[index]];
}
function add() {
    if (pick.value === null || form.entries.includes(pick.value)) return;
    form.entries.push(pick.value);
    pick.value = null;
}
function save() {
    if (props.page) form.put('/admin/site-pages/' + props.page.id);
    else form.post('/admin/site-pages');
}
</script>

<template>
    <Head :title="page ? 'Webseite bearbeiten' : 'Webseite erstellen'" />
    <main class="mx-auto w-full max-w-4xl space-y-6 p-6 sm:p-10">
        <header class="space-y-2">
            <h1 class="text-3xl font-semibold">{{ page ? 'Webseite bearbeiten' : 'Webseite erstellen' }}</h1>
            <Link v-if="visibleLink" :href="visibleLink" class="text-sm underline">Veröffentlichte Seite öffnen</Link>
        </header>
        <form class="space-y-6" @submit.prevent="save">
            <section class="grid gap-3 rounded-xl border bg-card p-5 sm:grid-cols-2" aria-label="Inhalt">
                <label class="space-y-1 sm:col-span-2">Titel
                    <input v-model="form.title" required maxlength="255" class="block w-full rounded-md border bg-background p-2" />
                </label>
                <label class="space-y-1">URL-Name
                    <input v-model="form.slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="100" class="block w-full rounded-md border bg-background p-2" />
                </label>
                <div class="self-end space-y-1 text-sm">
                    <p class="break-all text-muted-foreground">{{ address }}</p>
                    <button type="button" class="underline" @click="form.slug = 'startseite'">Als Startseite verwenden</button>
                </div>
                <label class="space-y-1">Inhaltstyp
                    <select v-model="form.kind" class="block w-full rounded-md border bg-background p-2">
                        <option value="page">Inhaltsseite</option>
                        <option value="collection">Sammelseite</option>
                    </select>
                </label>
                <label class="space-y-1">Sichtbar ab
                    <select v-model="form.visibility" class="block w-full rounded-md border bg-background p-2">
                        <option v-for="(label, level) in visibilities" :key="level" :value="Number(level)">{{ label }}</option>
                    </select>
                </label>
                <div class="space-y-1 sm:col-span-2">
                    <p>{{ bodyLabel }}</p>
                    <RichTextEditor v-model="bodyHtml" :label="bodyLabel" @text="updateBody" />
                </div>
            </section>
            <section v-if="form.kind === 'collection'" class="space-y-3 rounded-xl border bg-card p-5">
                <h2 class="text-lg font-semibold">Eingebundene Inhalte</h2>
                <p class="text-sm text-muted-foreground">Besucher brauchen Zugriff auf die Sammelseite und den jeweiligen Inhalt. Hat die Sammelseite eine Menübeschriftung, erscheinen eingebundene Seiten mit Menübeschriftung in ihrem Untermenü. Die Reihenfolge ergibt sich aus der Liste unten.</p>
                <div class="flex flex-wrap gap-2">
                    <select v-model="pick" aria-label="Inhaltsseite auswählen" class="min-w-0 grow rounded-md border bg-background p-2">
                        <option :value="null">Inhaltsseite wählen</option>
                        <option v-for="entry in available" :key="entry.id" :value="entry.id">{{ entry.title }}</option>
                    </select>
                    <button type="button" class="rounded-md border px-3 py-2" @click="add">Hinzufügen</button>
                </div>
                <ol class="space-y-2">
                    <li v-for="(id, index) in form.entries" :key="id" class="flex flex-wrap items-center gap-3 rounded-md border p-3 text-sm">
                        <span class="mr-auto">{{ labels.get(id)?.title }} · {{ visibilities[labels.get(id)?.visibility ?? 0] }}</span>
                        <button type="button" class="underline disabled:opacity-40" :disabled="index === 0" @click="move(index, -1)">Nach oben</button>
                        <button type="button" class="underline disabled:opacity-40" :disabled="index + 1 === form.entries.length" @click="move(index, 1)">Nach unten</button>
                        <button type="button" class="underline" @click="form.entries.splice(index, 1)">Entfernen</button>
                    </li>
                </ol>
            </section>
            <section class="grid gap-3 rounded-xl border bg-card p-5 sm:grid-cols-2">
                <h2 class="text-lg font-semibold sm:col-span-2">Menü und Veröffentlichung</h2>
                <label class="space-y-1">Menübeschriftung
                    <input v-model="form.menu_label" maxlength="120" placeholder="Leer lassen, um die Seite im Menü auszublenden" class="block w-full rounded-md border bg-background p-2" />
                </label>
                <label class="space-y-1">Menüposition
                    <input v-model.number="form.menu_position" type="number" min="0" max="65535" required class="block w-full rounded-md border bg-background p-2" />
                </label>
                <label class="flex items-center gap-2 sm:col-span-2"><input v-model="form.published" type="checkbox" /> Seite veröffentlichen</label>
            </section>
            <p v-for="error in form.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
            <p v-if="form.recentlySuccessful" role="status" class="text-sm">Gespeichert.</p>
            <button type="submit" class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-40" :disabled="form.processing">Seite speichern</button>
        </form>
    </main>
</template>
