<script setup lang="ts">
import { ref, watch } from 'vue';
import LearningDiagram from '@/components/LearningDiagram.vue';
import { diagramTemplates, type DiagramTemplate } from '@/lib/diagramTemplates';

defineProps<{ title: string }>();
const source = defineModel<string | null>({ required: true });
const template = ref<DiagramTemplate>('flowchart');
const preview = ref<string | null>(null);

watch(source, () => { preview.value = null; });

function addTemplate() {
    if (source.value?.trim()) return;
    source.value = diagramTemplates[template.value].source;
}
</script>

<template>
    <div class="space-y-2">
        <div v-if="!source?.trim()" class="flex flex-wrap gap-2">
            <select v-model="template" aria-label="Diagrammvorlage" class="rounded-md border bg-background p-2">
                <option v-for="(entry, key) in diagramTemplates" :key="key" :value="key">{{ entry.label }}</option>
            </select>
            <button type="button" class="rounded-md border px-3 py-2" @click="addTemplate">Vorlage einsetzen</button>
        </div>
        <label class="block space-y-1">Mermaid-Definition
            <textarea v-model="source" required rows="8" maxlength="8000" spellcheck="false"
                      class="block w-full rounded-md border bg-background p-2 font-mono text-sm" />
        </label>
        <button type="button" :disabled="!source?.trim()" class="rounded-md border px-3 py-2 disabled:opacity-40"
                @click="preview = source">Diagrammvorschau öffnen</button>
        <LearningDiagram v-if="preview" :title="title" :source="preview" />
    </div>
</template>
