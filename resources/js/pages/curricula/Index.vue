<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    plans: { id: number; title: string; description: string | null; shared: boolean; editable: boolean }[];
    canShare: boolean;
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Lehrpläne', href: '/curricula' }] } });

const form = useForm({ title: '', description: '', shared: false });
</script>

<template>
    <Head title="Lehrpläne" />
    <main class="mx-auto w-full max-w-5xl space-y-8 p-6 sm:p-10">
        <h1 class="text-3xl font-semibold">Lehrpläne</h1>
        <section aria-labelledby="create-plan" class="space-y-3 rounded-xl border bg-card p-5">
            <h2 id="create-plan" class="text-lg font-semibold">Lehrplan anlegen</h2>
            <form class="space-y-3" @submit.prevent="form.post('/curricula')">
                <label for="plan-title" class="block text-sm font-medium">Titel</label>
                <input id="plan-title" v-model="form.title" required maxlength="255" class="w-full rounded-md border bg-background p-2" />
                <label for="plan-description" class="block text-sm font-medium">Beschreibung</label>
                <textarea id="plan-description" v-model="form.description" maxlength="3000" rows="2" class="w-full rounded-md border bg-background p-2" />
                <label v-if="canShare" class="flex items-center gap-2 text-sm">
                    <input v-model="form.shared" type="checkbox" /> Für angemeldete Lernende sichtbar
                </label>
                <p v-for="error in form.errors" :key="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
                <button class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-50" :disabled="form.processing">
                    Lehrplan erstellen
                </button>
            </form>
        </section>

        <section aria-labelledby="available-plans" class="space-y-3">
            <h2 id="available-plans" class="text-lg font-semibold">Verfügbare Lehrpläne</h2>
            <p v-if="!plans.length" class="text-sm text-muted-foreground">Es sind noch keine Lehrpläne vorhanden.</p>
            <ul v-else class="divide-y rounded-xl border bg-card">
                <li v-for="plan in plans" :key="plan.id">
                    <Link :href="'/curricula/' + plan.id" class="block space-y-1 p-4 hover:bg-muted">
                        <p class="font-medium">{{ plan.title }}</p>
                        <p class="text-sm text-muted-foreground">{{ plan.shared ? 'Gemeinsam sichtbar' : 'Persönlich' }}</p>
                        <p v-if="plan.description" class="text-sm">{{ plan.description }}</p>
                    </Link>
                </li>
            </ul>
        </section>
    </main>
</template>
