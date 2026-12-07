<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{ id: string; title: string; prompt: string; area: string; savedAnswer: string }>();
const draft = useForm({ answer: props.savedAnswer });
</script>

<template>
    <article class="space-y-3 rounded-xl border bg-card p-5">
        <p class="text-sm text-muted-foreground">{{ area }}</p>
        <h3 class="font-semibold">{{ title }}</h3>
        <p>{{ prompt }}</p>
        <form class="space-y-3" @submit.prevent="draft.put('/learning/answers/' + id, { preserveScroll: true })">
            <label :for="id" class="block text-sm font-medium">Deine Antwort</label>
            <textarea :id="id" v-model="draft.answer" rows="4" maxlength="10000"
                      class="w-full rounded-md border bg-background p-3" />
            <p v-if="draft.errors.answer" role="alert">{{ draft.errors.answer }}</p>
            <button class="rounded-md border px-3 py-2 disabled:opacity-50" :disabled="draft.processing">
                Entwurf speichern
            </button>
            <span v-if="draft.recentlySuccessful" class="ml-3 text-sm" role="status">Gespeichert</span>
        </form>
    </article>
</template>
