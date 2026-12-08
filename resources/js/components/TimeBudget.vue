<script setup lang="ts">
import { computed, ref } from 'vue';

const budget = ref({
    window: '' as number | '',
    acceptance: '' as number | '',
    rollback: '' as number | '',
    reserve: '' as number | '',
});
const budgetFields = [
    { key: 'window', label: 'Wartungsfenster' },
    { key: 'acceptance', label: 'Abnahme' },
    { key: 'rollback', label: 'Rollback' },
    { key: 'reserve', label: 'Reserve' },
] as const;
const availableMinutes = computed(() => {
    const { window, acceptance, rollback, reserve } = budget.value;
    if ([window, acceptance, rollback, reserve].some(value => typeof value !== 'number' || !Number.isInteger(value) || value < 0)) {
        return null;
    }
    return Number(window) - Number(acceptance) - Number(rollback) - Number(reserve);
});
const budgetSegments = computed(() => {
    if (availableMinutes.value === null || availableMinutes.value < 0 || !budget.value.window) return [];
    return [
        { label: 'Umstellung', minutes: availableMinutes.value, color: 'bg-primary' },
        { label: 'Abnahme', minutes: Number(budget.value.acceptance), color: 'bg-sky-500' },
        { label: 'Rollback', minutes: Number(budget.value.rollback), color: 'bg-orange-500' },
        { label: 'Reserve', minutes: Number(budget.value.reserve), color: 'bg-muted-foreground' },
    ];
});
</script>

<template>
    <section class="space-y-4 rounded-lg border p-4">
        <h4 class="font-semibold">Zeitbudget berechnen</h4>
        <p class="text-sm text-muted-foreground">Trage die Zeiten aus der Fallbeschreibung ein. Alle Angaben sind in Minuten.</p>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <label v-for="field in budgetFields" :key="field.key" class="space-y-1 text-sm">
                <span class="block">{{ field.label }}</span>
                <input v-model.number="budget[field.key]" type="number" min="0" step="1"
                       class="w-full rounded-md border bg-background p-2" />
            </label>
        </div>
        <p v-if="availableMinutes !== null" role="status" class="font-medium">
            {{ availableMinutes >= 0 ? availableMinutes + ' Minuten für die Umstellung' : 'Das Wartungsfenster wird um ' + Math.abs(availableMinutes) + ' Minuten überschritten.' }}
        </p>
        <div v-if="budgetSegments.length" class="space-y-2">
            <div class="flex h-3 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                <div v-for="segment in budgetSegments" :key="segment.label" :class="segment.color"
                     :style="{ width: (segment.minutes / Number(budget.window)) * 100 + '%' }" />
            </div>
            <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                <li v-for="segment in budgetSegments" :key="segment.label">{{ segment.label }} · {{ segment.minutes }} Min.</li>
            </ul>
        </div>
    </section>
</template>
