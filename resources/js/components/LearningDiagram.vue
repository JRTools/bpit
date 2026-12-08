<script setup lang="ts">
import { onMounted, ref, useId, watch } from 'vue';

const props = defineProps<{ title: string; source?: string | null }>();
const renderId = 'diagram-' + useId().replace(/[^a-zA-Z0-9_-]/g, '-');
const mounted = ref(false);
const image = ref<string | null>(null);
const failed = ref(false);
let renderCount = 0;

onMounted(() => { mounted.value = true; });

watch([mounted, () => props.source], async ([ready, source], _, onCleanup) => {
    image.value = null;
    failed.value = false;
    if (!ready || !source?.trim()) return;

    const value = source.trim();
    if (value.length > 8000 || value.includes('%%{')
        || !/^(?:flowchart|graph|sequenceDiagram|classDiagram|stateDiagram(?:-v2)?|erDiagram|gantt)(?:\s|$)/.test(value)) {
        failed.value = true;
        return;
    }

    let current = true;
    const id = renderId + '-' + ++renderCount;
    onCleanup(() => { current = false; });
    try {
        const { default: mermaid } = await import('mermaid');
        if (!current) return;
        mermaid.initialize({
            startOnLoad: false,
            securityLevel: 'strict',
            htmlLabels: false,
            suppressErrorRendering: true,
            maxEdges: 120,
            maxTextSize: 8000,
        });
        const { svg } = await mermaid.render(id, value);
        if (current) image.value = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
    } catch {
        if (current) failed.value = true;
    }
}, { immediate: true });
</script>

<template>
    <figure class="space-y-2">
        <div v-if="image" class="overflow-x-auto rounded-md border bg-white p-3">
            <img :src="image" :alt="title" class="mx-auto h-auto max-w-full" />
        </div>
        <p v-else-if="failed" role="status" class="text-sm text-destructive">Das Diagramm kann mit dieser Definition nicht dargestellt werden.</p>
        <p v-else-if="source?.trim()" role="status" class="text-sm text-muted-foreground">Diagramm wird geladen.</p>
        <figcaption v-if="$slots.default">
            <slot />
        </figcaption>
    </figure>
</template>
