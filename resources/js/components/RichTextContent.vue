<script setup lang="ts">
import DOMPurify from 'dompurify';
import { computed } from 'vue';

const props = defineProps<{ html?: string | null; text?: string | null }>();
const safeHtml = computed(() => props.html && DOMPurify.isSupported
    ? DOMPurify.sanitize(props.html, {
        ALLOWED_TAGS: ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'em', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'a'],
        ALLOWED_ATTR: ['href', 'title', 'colspan', 'rowspan', 'scope'],
    })
    : '');
</script>

<template>
    <div v-if="safeHtml" class="rich-text leading-relaxed" v-html="safeHtml" />
    <div v-else-if="text" class="whitespace-pre-wrap leading-relaxed">{{ text }}</div>
</template>

<style>
.rich-text > * + * { margin-top: 0.75rem; }
.rich-text h2 { font-size: 1.5rem; font-weight: 600; }
.rich-text h3 { font-size: 1.25rem; font-weight: 600; }
.rich-text h4 { font-weight: 600; }
.rich-text ul { list-style: disc; padding-inline-start: 1.5rem; }
.rich-text ol { list-style: decimal; padding-inline-start: 1.5rem; }
.rich-text blockquote { border-inline-start: 3px solid currentColor; padding-inline-start: 1rem; }
.rich-text { overflow-wrap: anywhere; }
.rich-text pre { overflow-x: auto; padding: 0.75rem; background: var(--muted); }
.rich-text table { display: block; overflow-x: auto; border-collapse: collapse; }
.rich-text th, .rich-text td { border: 1px solid var(--border); padding: 0.35rem 0.65rem; }
.rich-text a { text-decoration: underline; }
</style>
