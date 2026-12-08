<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

export type LearningNode = { key: string; label: string; goal?: number; children: LearningNode[]; expanded: boolean };
defineProps<{ nodes: LearningNode[]; plan: number; active?: number }>();
</script>

<template>
    <ul class="space-y-2 pl-3">
        <li v-for="node in nodes" :key="node.key">
            <details v-if="node.children.length" :open="node.expanded || undefined">
                <summary class="cursor-pointer rounded-sm text-sm font-medium leading-snug">
                    <Link v-if="node.goal" :href="'/learn?plan=' + plan + '&goal=' + node.goal" :aria-current="active === node.goal ? 'page' : undefined"
                          class="underline-offset-4 hover:underline" :class="{ 'text-primary underline': active === node.goal }">{{ node.label }}</Link>
                    <span v-else>{{ node.label }}</span>
                </summary>
                <LearningTree class="mt-2 border-l" :nodes="node.children" :plan="plan" :active="active" />
            </details>
            <Link v-else-if="node.goal" :href="'/learn?plan=' + plan + '&goal=' + node.goal" :aria-current="active === node.goal ? 'page' : undefined"
                  class="block text-sm leading-snug underline-offset-4 hover:underline" :class="{ 'text-primary underline': active === node.goal }">
                {{ node.label }}
            </Link>
            <span v-else class="text-sm text-muted-foreground">{{ node.label }}</span>
        </li>
    </ul>
</template>
